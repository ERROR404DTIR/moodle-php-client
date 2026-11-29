<?php
/**
 * Function catalog: plugin-type components (block, auth, enrol, gradereport, tool, report, message, ...).
 * Snapshot; see catalog/core.php for the format. Regenerate: php tools/sync-catalog.php <url> <token>
 */
return [
    'aiplacement_courseassist' => 'explain_text summarise_text',
    'aiplacement_editor' => 'generate_image generate_text',
    'auth_email' => 'get_signup_settings signup_user',
    'block_accessreview' => 'get_module_data get_section_data',
    'block_recentlyaccesseditems' => 'get_recent_items',
    'block_starredcourses' => 'get_starred_courses',
    'customfield_number' => 'recalculate_value',
    'editor_tiny' => 'get_configuration',
    'enrol_guest' => 'get_instance_info validate_password',
    'enrol_manual' => 'enrol_users unenrol_users',
    'enrol_meta' => 'add_instances delete_instances',
    'enrol_self' => 'enrol_user get_instance_info',
    'gradereport_grader' => 'get_users_in_report',
    'gradereport_overview' => 'get_course_grades view_grade_report',
    'gradereport_singleview' => 'get_grade_items_for_search_widget',
    'gradereport_user' => 'get_access_information get_grade_items get_grades_table view_grade_report',
    'gradingform_guide' => 'grader_gradingpanel_fetch grader_gradingpanel_store',
    'gradingform_rubric' => 'grader_gradingpanel_fetch grader_gradingpanel_store',
    'message_airnotifier' => 'are_notification_preferences_configured enable_device get_user_devices is_system_configured',
    'message_popup' => 'get_popup_notifications get_unread_popup_notification_count',
    'report_competency' => 'data_for_report',
    'report_insights' => 'action_executed set_fixed_prediction set_notuseful_prediction',
    'tool_analytics' => 'potential_contexts',
    'tool_dataprivacy' => 'approve_data_request bulk_approve_data_requests bulk_deny_data_requests cancel_data_request contact_dpo create_data_request deny_data_request get_data_request get_data_requests get_users mark_complete',
    'tool_lp' => 'data_for_competencies_manage_page data_for_competency_frameworks_manage_page data_for_competency_summary data_for_course_competencies_page data_for_plan_page data_for_plans_page data_for_related_competencies_section data_for_template_competencies_page data_for_templates_manage_page data_for_user_competency_summary data_for_user_competency_summary_in_course data_for_user_competency_summary_in_plan data_for_user_evidence_list_page data_for_user_evidence_page list_courses_using_competency search_cohorts search_users',
    'tool_mobile' => 'call_external_functions get_autologin_key get_config get_content get_plugins_supporting_mobile get_public_config get_tokens_for_qr_login',
    'tool_templatelibrary' => 'list_templates load_canonical_template',
    'tool_usertours' => 'complete_tour fetch_and_start_tour reset_tour step_shown',
    'tool_xmldb' => 'invoke_move_action',
];
