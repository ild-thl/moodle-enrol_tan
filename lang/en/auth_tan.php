<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'TAN Guest Login';

// Login & TAN Generation
$string['existingtan'] = 'Login with existing TAN';
$string['entertan'] = 'Enter your TAN';
$string['newtanheader'] = 'Create new guest access';
$string['newtandescent'] = 'Don\'t have a TAN yet? Generate a new pseudonymous access here to save your progress.';
$string['generatenewtan'] = 'Generate new TAN';
$string['tancreatedtitle'] = 'Your pseudonymous access has been created!';
$string['tancreateddesc'] = 'Please write down your TAN carefully. You will need it to return to this account and your progress later:';
$string['gotocourse'] = 'Go directly to course';
$string['accountalreadyconfirmed'] = 'This account has already been confirmed. Please log in regularly with your credentials.';

// Errors & Rate Limiting
$string['invaliddtan'] = 'The entered TAN is invalid or does not exist.';
$string['ratelimiterror'] = 'Too many requests from your IP address. Please try again in a few minutes{$a}.';$string['generate_max_attempts'] = 'Max TAN generations per IP';
$string['generate_max_attempts_desc'] = 'Maximum number of newly generated TANs per IP address within the time window.';
$string['generate_window_seconds'] = 'TAN generation window (seconds)';
$string['generate_window_seconds_desc'] = 'Time window in seconds for TAN generation rate limiting (e.g., 900 for 15 minutes).';


$string['login_window_seconds'] = 'TAN login window (seconds)';
$string['login_window_seconds_desc'] = 'Time window in seconds for TAN login rate limiting (e.g., 900 for 15 minutes).';
$string['loginratelimiterror'] = 'Too many login attempts from your IP address. Please try again in a few minutes{$a}.';
$string['ratelimitregisterlink'] = ' or create your own account here';


// Scheduled Task
$string['taskcleanup'] = 'Clean up old TAN sessions and ghost users';

// Account Upgrade (Convert TAN Account to Regular Account)
$string['upgradeheader'] = 'Convert account to permanent access';
$string['upgradeaccount'] = 'Convert account now';
$string['upgradetitle'] = 'Convert Guest Account';

$string['emailasusername'] = 'Use email address as username';
$string['upgradeemailnotice'] = 'After submitting, a confirmation email will be sent to your address. Your account will only be fully activated after you click the confirmation link.';
$string['upgradeemailsent'] = 'Confirmation email required: We have sent a confirmation email to <strong>{$a}</strong>. Please click the link in the email before logging in with your regular credentials.';
$string['upgradeemailfailed'] = 'The account was prepared for email confirmation, but the email could not be sent. Please check Moodle\'s outgoing mail configuration.';
$string['upgradeinvalidpassword'] = 'Please enter a valid password.';
$string['upgradeemailexists'] = 'This email address is already used by another account.';
$string['upgradeusernameexists'] = 'This username is already taken.';
$string['upgradealreadyregular'] = 'This account is already a regular account.';
$string['upgradeinvalidusername'] = 'Please enter a valid username.';

// Additions for the TAN reminder page and account upgrade.

$string['remindertitle'] = 'Note your TAN or register an account';
$string['reminderdesc'] = 'Save your TAN to sign in again later, or upgrade your guest access to a permanent account.';
$string['remindernotaninsession'] = 'Your TAN is no longer cached in this session. You can still register a permanent account or continue to the course.';
$string['reminderupgradebtn'] = 'Register permanently now';

// Plugin Settings
$string['targetcourseid'] = 'Target course ID (fallback)';



$string['disabled'] = 'The required authentication is disabled.';
$string['busy'] = 'Please try again.';
$string['coursenotavailable'] = 'This course is not available for TAN enrolment.';
$string['joincourse'] = 'Enrol in this course';
$string['invalidcaptcha'] = 'CAPTCHA verification failed.';
$string['invaliddetails'] = 'Check your name, username and email address.';

$string['pendingnotice'] = 'A confirmation email has been sent. Your TAN account remains unchanged until confirmation.';
$string['invalidconfirmation'] = 'The confirmation link is invalid or expired.';
$string['confirmationlogin'] = 'Open the link in the browser where the corresponding TAN account is signed in.';
$string['conversiondone'] = 'Your account has been converted. Sign in with your regular credentials.';
$string['upgradeemailfailed'] = 'Email delivery failed. Your TAN account remains unchanged.';
$string['privacy:userid'] = 'User ID';
$string['privacy:hash'] = 'Credential hash';
$string['privacy:ip'] = 'Legacy IP field (cleared)';
$string['privacy:created'] = 'Creation time';
$string['privacy:payload'] = 'Unconfirmed name and email details';
$string['privacy:expires'] = 'Expiry time';
$string['privacy:sessions'] = 'TAN mappings';
$string['privacy:pending'] = 'Pending account conversions';
$string['privacy:attempts'] = 'Short-lived attempts without a user ID';
$string['privacy:bucket'] = 'Pseudonymous IP and action key';
$string['upgradedesc'] = 'Enter your name and email address. Choose a password after confirming your email.';

$string['confirmationbody'] = 'Open this link within 24 hours on any device and choose your password: {$a}';
$string['conversiondoneauto'] = 'Your permanent account is ready. You are now signed in.';
$string['otheraccount'] = 'Sign out of the other account before opening the confirmation link again.';
$string['regularsignup'] = 'Create a regular account';
$string['cleanup_unused'] = 'Retention for unused TAN accounts';
$string['cleanup_progress'] = 'Retention for TAN accounts with significant progress';
$string['progress_threshold'] = 'Minimum number of distinct activities with recorded progress';
$string['cleanup_dryrun'] = 'Simulate account cleanup (no deletion)';
$string['global_generate_limit'] = 'Site-wide TAN creation limit per 15 minutes';
$string['cleanup_inactivity'] = 'Retention for TAN accounts with learning activity';
$string['cleanup_inactivity_desc'] = 'Inactivity period. Zero disables all automatic account deletion.';
$string['targetcourseid_desc'] = 'Optional course ID. Zero or the site home page means no default course. Explicit course links take priority.';
$string['login_max_attempts'] = 'Maximum failed TAN logins per IP';
$string['login_max_attempts_desc'] = 'Only failed authentication attempts count.';
