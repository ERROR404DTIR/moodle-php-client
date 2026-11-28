<?php
namespace MoodleWS;

use MoodleWS\Exception\MoodleException;

/**
 * Everything about files:
 *   upload()          -> POST /webservice/upload.php   (multipart; lands in a DRAFT area or the PRIVATE files)
 *   download()        -> GET  /webservice/pluginfile.php/... ?token=...
 *   url()             -> turn any pluginfile URL from an API response into a tokenised download URL
 *   browse()/newDraftId()/deleteDraft()/... -> thin wrappers over core_files_* and core_user_* functions
 *
 * Typical flow to attach files to something (assignment, forum post, message...):
 *   $draft = $moodle->files()->uploadToDraft(['/tmp/a.pdf', '/tmp/b.png']);   // draft itemid
 *   ... pass $draft as the "itemid"/"filemanager" value of the function that saves the content.
 */
class Files
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * @param string $pathOrBytes local file path, or raw bytes (then $filename is required)
     * @param array  $opt filearea ('draft' default | 'private'), itemid (0 = new draft), filepath ('/'), mime, timeout
     * @return array list of stored file descriptors (filename, filepath, itemid, contextid, component, filearea, ...)
     */
    public function upload(string $pathOrBytes, string $filename = '', array $opt = []): array
    {
        $isPath = strlen($pathOrBytes) < 4096 && strpos($pathOrBytes, "\0") === false && @is_file($pathOrBytes);
        $tmp = null;
        if ($isPath) {
            $path = $pathOrBytes;
            $filename = $filename !== '' ? $filename : basename($path);
        } else {
            if ($filename === '') {
                throw new \InvalidArgumentException('Give a filename when uploading raw bytes.');
            }
            $tmp = tempnam(sys_get_temp_dir(), 'mws');
            file_put_contents($tmp, $pathOrBytes);
            $path = $tmp;
        }
        if (!class_exists('CURLFile')) {
            throw new \RuntimeException('Uploading needs the PHP cURL extension.');
        }
        $fields = [
            'token' => $this->client->cfg->token,
            'filepath' => $opt['filepath'] ?? '/',
            'itemid' => (string)($opt['itemid'] ?? 0),
            'filearea' => $opt['filearea'] ?? 'draft',
            'file_1' => new \CURLFile($path, $opt['mime'] ?? 'application/octet-stream', $filename),
        ];
        try {
            $res = $this->client->http()->send(
                'POST',
                $this->client->cfg->baseUrl . '/webservice/upload.php',
                $fields,
                ['multipart' => true, 'timeout' => $opt['timeout'] ?? 300, 'retries' => 0]
            );
        } finally {
            if ($tmp !== null) {
                @unlink($tmp);
            }
        }
        $d = json_decode(ltrim($res['body'], "\xEF\xBB\xBF"), true);
        if (!is_array($d)) {
            throw new MoodleException('Upload failed (HTTP ' . $res['status'] . '): ' . substr(strip_tags($res['body']), 0, 200), 'uploadfailed', 'webservice/upload.php');
        }
        if (isset($d['error']) || isset($d['exception'])) {
            throw MoodleException::fromResponse($d, 'webservice/upload.php');
        }
        return $d;
    }

    /** Upload several files into ONE draft area (itemid is reused after the first upload). */
    public function uploadMany(array $paths, array $opt = []): array
    {
        $all = [];
        foreach ($paths as $p) {
            $r = $this->upload($p, '', $opt);
            $opt['itemid'] = $r[0]['itemid'] ?? ($opt['itemid'] ?? 0);
            $all = array_merge($all, $r);
        }
        return $all;
    }

    /** @return int the draft itemid holding all the uploaded files */
    public function uploadToDraft(array $paths): int
    {
        $r = $this->uploadMany($paths);
        return (int)($r[0]['itemid'] ?? 0);
    }

    /** Add the token to a file URL from an API response (and force the /webservice/pluginfile.php endpoint). */
    public function url(string $fileUrl): string
    {
        $u = $fileUrl;
        if (strpos($u, '/webservice/pluginfile.php') === false) {
            $u = str_replace('/pluginfile.php', '/webservice/pluginfile.php', $u);
        }
        $u = rtrim((string)preg_replace('/([?&])token=[^&]*&?/', '$1', $u), '?&');
        return $u . (strpos($u, '?') === false ? '?' : '&') . 'token=' . rawurlencode($this->client->cfg->token);
    }

    /**
     * @param string|null $dest file path to stream into (recommended for big files); null = return the bytes
     * @return string the destination path, or the file bytes
     */
    public function download(string $fileUrl, ?string $dest = null)
    {
        $opt = ['idempotent' => true, 'timeout' => 300];
        if ($dest !== null) {
            $opt['sink'] = $dest;
        }
        $res = $this->client->http()->send('GET', $this->url($fileUrl), [], $opt);
        if ($res['status'] >= 400) {
            if ($dest !== null) {
                @unlink($dest);
            }
            throw new MoodleException('Download failed: HTTP ' . $res['status'], 'downloadfailed', 'pluginfile');
        }
        $head = $dest !== null ? (filesize($dest) < 4096 ? (string)file_get_contents($dest) : '') : $res['body'];
        if ($head !== '' && $head[0] === '{') {
            $j = json_decode($head, true);
            if (is_array($j) && isset($j['exception'])) {
                if ($dest !== null) {
                    @unlink($dest);
                }
                throw MoodleException::fromResponse($j, 'pluginfile');
            }
        }
        return $dest !== null ? $dest : $res['body'];
    }

    // ---- thin wrappers -----------------------------------------------------------------------

    /** core_files_get_files: contextid, component, filearea, itemid, filepath, filename (+ contextlevel/instanceid). */
    public function browse(array $params): array
    {
        return $this->client->call('core_files_get_files', $params);
    }

    /** core_files_upload: small files as base64 straight into a known area (needs capability for that area). */
    public function uploadInline(array $params, string $bytes): array
    {
        $params['filecontent'] = base64_encode($bytes);
        return $this->client->call('core_files_upload', $params);
    }

    public function newDraftId(): int
    {
        $r = $this->client->call('core_files_get_unused_draft_itemid');
        return (int)($r['itemid'] ?? 0);
    }

    /** @param array $files [['filepath' => '/', 'filename' => 'a.txt'], ...] */
    public function deleteDraft(int $draftId, array $files): array
    {
        return $this->client->call('core_files_delete_draft_files', ['draftitemid' => $draftId, 'files' => $files]);
    }

    public function privateInfo(): array
    {
        return $this->client->call('core_user_get_private_files_info');
    }

    /** Copy a draft area into the user's private files. */
    public function addToPrivate(int $draftId): array
    {
        return $this->client->call('core_user_add_user_private_files', ['draftid' => $draftId]);
    }
}
