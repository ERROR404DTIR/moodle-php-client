<?php
/**
 * Function catalog: mod_* activity modules (snapshot; see catalog/core.php for the format).
 * Newer/plugin functions: regenerate with  php tools/sync-catalog.php <url> <token>
 */
return [
    'mod_assign' => 'copy_previous_attempt get_assignments get_grades get_participant get_submission_status get_submissions get_user_flags get_user_mappings list_participants lock_submissions remove_submission reveal_identities revert_submissions_to_draft save_grade save_grades save_submission save_user_extensions set_user_flags start_submission submit_for_grading submit_grading_form unlock_submissions view_assign view_grading_table view_submission_status',
    'mod_bigbluebuttonbn' => 'can_join completion_update_state end_meeting get_bigbluebuttonbns_by_courses get_join_url get_recordings get_recordings_to_import meeting_info update_recording view_bigbluebuttonbn',
    'mod_book' => 'get_books_by_courses view_book',
    'mod_chat' => 'get_chat_latest_messages get_chat_users get_chats_by_courses get_session_messages get_sessions login_user send_chat_message view_chat',
    'mod_choice' => 'delete_choice_responses get_choice_options get_choice_results get_choices_by_courses submit_choice_response view_choice',
    'mod_data' => 'add_entry approve_entry delete_entry get_data_access_information get_databases_by_courses get_entries get_entry get_fields search_entries update_entry view_database',
    'mod_feedback' => 'get_analysis get_current_completed_tmp get_feedback_access_information get_feedbacks_by_courses get_finished_responses get_items get_last_completed get_non_respondents get_page_items get_responses_analysis get_unfinished_responses launch_feedback process_page view_feedback',
    'mod_folder' => 'get_folders_by_courses view_folder',
    'mod_forum' => 'add_discussion add_discussion_post can_add_discussion delete_post get_discussion_post get_discussion_posts get_discussion_posts_by_userid get_forum_access_information get_forum_discussion_posts get_forum_discussions get_forum_discussions_paginated get_forums_by_courses prepare_draft_area_for_post set_lock_state set_pin_state set_subscription_state toggle_favourite_state update_discussion_post view_forum view_forum_discussion',
    'mod_glossary' => 'add_entry delete_entry get_authors get_categories get_entries_by_author get_entries_by_author_id get_entries_by_category get_entries_by_date get_entries_by_letter get_entries_by_search get_entries_by_term get_entries_to_approve get_entry_by_id get_glossaries_by_courses prepare_entry_for_edition update_entry view_entry view_glossary',
    'mod_h5pactivity' => 'get_attempts get_h5pactivities_by_courses get_results get_user_attempts log_report_viewed view_h5pactivity',
    'mod_imscp' => 'get_imscps_by_courses view_imscp',
    'mod_label' => 'get_labels_by_courses',
    'mod_lesson' => 'finish_attempt get_attempts_overview get_content_pages_viewed get_lesson get_lesson_access_information get_lessons_by_courses get_page_data get_pages get_pages_possible_jumps get_questions_attempts get_user_attempt get_user_attempt_grade get_user_grade get_user_timers launch_attempt process_page view_lesson',
    'mod_lti' => 'create_tool_proxy create_tool_type delete_tool_proxy delete_tool_type get_ltis_by_courses get_tool_launch_data get_tool_proxies get_tool_proxy_registration_request get_tool_types is_cartridge update_tool_type view_lti',
    'mod_page' => 'get_pages_by_courses view_page',
    'mod_quiz' => 'add_random_questions get_attempt_access_information get_attempt_data get_attempt_review get_attempt_summary get_combined_review_options get_edit_structure get_quiz_access_information get_quiz_feedback_for_grade get_quiz_required_qtypes get_quizzes_by_courses get_user_attempts get_user_best_grade process_attempt save_attempt set_question_version start_attempt view_attempt view_attempt_review view_attempt_summary view_quiz',
    'mod_resource' => 'get_resources_by_courses view_resource',
    'mod_scorm' => 'get_scorm_access_information get_scorm_attempt_count get_scorm_sco_tracks get_scorm_scoes get_scorm_user_data get_scorms_by_courses insert_scorm_tracks launch_sco view_scorm',
    'mod_survey' => 'get_questions get_surveys_by_courses submit_answers view_survey',
    'mod_url' => 'get_urls_by_courses view_url',
    'mod_wiki' => 'edit_page get_page_contents get_page_for_editing get_subwiki_files get_subwiki_pages get_subwikis get_wikis_by_courses new_page view_page view_wiki',
    'mod_workshop' => 'add_submission delete_submission evaluate_assessment evaluate_submission get_assessment get_assessment_form_definition get_grades get_grades_report get_reviewer_assessments get_submission get_submission_assessments get_submissions get_user_plan get_workshop_access_information get_workshops_by_courses update_assessment update_submission view_submission view_workshop',
];
