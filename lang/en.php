<?php
// lang/en.php
// English translation dictionary

return [
    'portal_title' => 'CityCare - Digital Complaint Portal',
    'nav_home' => 'Home',
    'nav_lodge' => 'Lodge Complaint',
    'nav_track' => 'Track Complaint',
    'nav_replies' => 'Replies',
    'nav_login' => 'Login',
    'nav_register' => 'Register',
    'nav_logout' => 'Logout',
    'nav_dashboard' => 'Dashboard',
    
    // Home Page
    'hero_title' => 'Welcome to CityCare',
    'hero_subtitle' => 'Your City. Your Voice. Our Responsibility.',
    'hero_cta' => 'Register Your Complaint',
    'stats_total' => 'Total Complaints',
    'stats_resolved' => 'Resolved',
    'stats_pending' => 'Pending',
    'stats_active_depts' => 'Active Departments',
    
    // How It Works
    'how_works_title' => 'How It Works',
    'step_1_title' => '1. Submit',
    'step_1_desc' => 'File your complaint online with location, description and optional photo.',
    'step_2_title' => '2. Assigned',
    'step_2_desc' => 'Admin assigns the complaint to the respective ward department officer.',
    'step_3_title' => '3. Verified',
    'step_3_desc' => 'Department technicians inspect the site and log current status details.',
    'step_4_title' => '4. Resolved',
    'step_4_desc' => 'Work is carried out, verified, and updated with a resolution photo.',
    'step_5_title' => '5. Notified',
    'step_5_desc' => 'Citizen receives a status notification and provides feedback closure.',
    
    // Complaint Categories
    'cat_title' => 'Select a Grievance Category',
    'cat_road' => 'Road & Potholes',
    'cat_garbage' => 'Garbage Collection',
    'cat_water' => 'Water Leakage',
    'cat_lights' => 'Street Lights',
    'cat_drainage' => 'Drainage Blockage',
    'cat_illegal' => 'Illegal Construction',
    'cat_animals' => 'Stray Animals',
    'cat_other' => 'Other Municipal Issues',
    
    // Common Form Fields
    'full_name' => 'Full Name',
    'mobile_number' => 'Mobile Number',
    'email_address' => 'Email Address',
    'password' => 'Password',
    'confirm_password' => 'Confirm Password',
    'address' => 'Address / Street',
    'ward_zone' => 'City Ward / Zone',
    'user_type' => 'User Role',
    'lang_pref' => 'Language Preference',
    'citizen' => 'Citizen',
    'admin' => 'Administrator',
    'staff' => 'Department Staff',
    'submit' => 'Submit Details',
    'reset' => 'Reset Form',
    
    // Placeholders & Helpers
    'enter_full_name' => 'Enter your full legal name',
    'enter_mobile' => 'Enter 10-digit mobile number',
    'enter_email' => 'Enter valid email address',
    'enter_address' => 'Enter complete home or business address',
    'select_ward' => '-- Select Ward / Zone --',
    'password_strength' => 'Password Strength',
    'strength_weak' => 'Weak Password',
    'strength_medium' => 'Medium Strength',
    'strength_strong' => 'Strong Password',
    
    // Headers & Footers
    'gov_helpline' => 'Centralised CityCare Helpline: 1800-11-2026',
    'gov_disclaimer' => 'Disclaimer: This portal is a mock deployment for civic evaluation under Digital India standards. All submitted data is logged for simulated processing.',
    'gov_copyright' => '© 2026 CityCare. All Rights Reserved.',
    'gov_last_updated' => 'Last Updated: June 14, 2026',
    
    // Status Badges
    'status_pending' => 'Pending',
    'status_in_progress' => 'In Progress',
    'status_resolved' => 'Resolved',
    'status_closed' => 'Closed',
    
    // Notifications & Errors
    'error_required' => 'This field is required.',
    'error_mobile_format' => 'Mobile number must be exactly 10 digits.',
    'error_password_match' => 'Passwords do not match.',
    'error_min_length' => 'Minimum length is not met.',
    'error_email_format' => 'Invalid email format.',
    'otp_heading' => 'Two-Factor Mobile OTP Verification',
    'otp_helper' => 'A verification code has been simulated and sent to your registered mobile number. For demo purposes, we have auto-filled it.',
    'otp_code' => 'Enter 4-Digit OTP',
    'verify_otp' => 'Verify OTP',
    'success_register' => 'Registration successful! You can now log in.',
    'login_title' => 'Secure Portal Access',
    'login_btn' => 'Secure Sign In',
    'remember_me' => 'Remember Me',
    'forgot_password' => 'Forgot Password?',
    'username_placeholder' => 'Enter mobile number or email',
    
    // Dashboard & Tracking
    'citizen_dashboard_title' => 'Citizen Grievance Center',
    'welcome_back' => 'Welcome back',
    'register_new' => 'Register New Complaint',
    'track_my' => 'Track My Complaints',
    'view_replies' => 'View Replies',
    'update_profile' => 'Update Profile',
    'recent_complaints' => 'Your Recent Complaints',
    'ticket_id' => 'Ticket ID',
    'category' => 'Category',
    'date_submitted' => 'Date Filed',
    'status' => 'Current Status',
    'actions' => 'Actions',
    'view_details' => 'View Details',
    'no_complaints' => 'You have not submitted any complaints yet.',
    'notifications_panel' => 'Official Communications',
    
    // Lodge Form
    'lodge_title' => 'Register Civic Grievance Form',
    'date_today' => 'Application Date',
    'sub_category' => 'Sub-Category',
    'select_category_first' => '-- Select Category First --',
    'location_label' => 'Geotagging Location',
    'use_my_location' => 'Get Geolocation Coordinates',
    'description_label' => 'Description of Grievance',
    'description_helper' => 'Describe the issue clearly (min 30 chars, max 500 chars). Keep it specific.',
    'upload_photo' => 'Upload Grievance Photograph',
    'upload_photo_helper' => 'Only JPG/PNG images up to 2MB allowed.',
    'priority_level' => 'Priority Level',
    'priority_normal' => 'Normal Priority',
    'priority_urgent' => 'Urgent Priority',
    'characters' => 'characters',
    
    // Tracking Page
    'public_tracking_title' => 'Track Public Complaint Status',
    'enter_ticket_tracking' => 'Enter Ticket ID (e.g. CMP-YYYYMMDD-XXXX) or Registered Mobile Number',
    'btn_track' => 'Search Ticket',
    'stepper_submitted' => 'Complaint Submitted',
    'stepper_assigned' => 'Assigned to Department',
    'stepper_inspect' => 'Under Technical Inspection',
    'stepper_wip' => 'Rectification Work in Progress',
    'stepper_resolved' => 'Grievance Resolved',
    'official_remarks' => 'Official Status History',
    'add_followup' => 'Post Follow-up Comment',
    'post_comment' => 'Submit Comment',
    'satisfaction_close' => 'Mark as Satisfied (Close Ticket)',
    'announcement_title' => 'Important Public Announcements'
];
?>
