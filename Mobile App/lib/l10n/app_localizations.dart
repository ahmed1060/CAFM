import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ar.dart';
import 'app_localizations_en.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale) : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations? of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations);
  }

  static const LocalizationsDelegate<AppLocalizations> delegate = _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates = <LocalizationsDelegate<dynamic>>[
    delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('ar'),
    Locale('en')
  ];

  /// No description provided for @appName.
  ///
  /// In en, this message translates to:
  /// **'Tameer'**
  String get appName;

  /// No description provided for @app_subtitle.
  ///
  /// In en, this message translates to:
  /// **'Facilities Management Platform'**
  String get app_subtitle;

  /// No description provided for @client_app_text.
  ///
  /// In en, this message translates to:
  /// **'Submit & Track Requests'**
  String get client_app_text;

  /// No description provided for @home.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get home;

  /// No description provided for @welcome.
  ///
  /// In en, this message translates to:
  /// **'Welcome!'**
  String get welcome;

  /// No description provided for @changeTheme.
  ///
  /// In en, this message translates to:
  /// **'Change Theme'**
  String get changeTheme;

  /// No description provided for @changeLanguage.
  ///
  /// In en, this message translates to:
  /// **'Change Language'**
  String get changeLanguage;

  /// No description provided for @changePassword.
  ///
  /// In en, this message translates to:
  /// **'Change Password'**
  String get changePassword;

  /// No description provided for @selectTheme.
  ///
  /// In en, this message translates to:
  /// **'Select Theme'**
  String get selectTheme;

  /// No description provided for @selectLanguage.
  ///
  /// In en, this message translates to:
  /// **'Select Language'**
  String get selectLanguage;

  /// No description provided for @lightTheme.
  ///
  /// In en, this message translates to:
  /// **'Light Theme'**
  String get lightTheme;

  /// No description provided for @darkTheme.
  ///
  /// In en, this message translates to:
  /// **'Dark Theme'**
  String get darkTheme;

  /// No description provided for @systemTheme.
  ///
  /// In en, this message translates to:
  /// **'System Theme'**
  String get systemTheme;

  /// No description provided for @welcome_back.
  ///
  /// In en, this message translates to:
  /// **'Welcome Back'**
  String get welcome_back;

  /// No description provided for @login_slogo.
  ///
  /// In en, this message translates to:
  /// **'Sign in to continue.'**
  String get login_slogo;

  /// No description provided for @email.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get email;

  /// No description provided for @enter_your_email.
  ///
  /// In en, this message translates to:
  /// **'Enter Your Email'**
  String get enter_your_email;

  /// No description provided for @password.
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get password;

  /// No description provided for @enter_your_password.
  ///
  /// In en, this message translates to:
  /// **'Enter Your Password'**
  String get enter_your_password;

  /// No description provided for @login.
  ///
  /// In en, this message translates to:
  /// **'Login'**
  String get login;

  /// No description provided for @donot_have_account.
  ///
  /// In en, this message translates to:
  /// **'Don\'t have an account?'**
  String get donot_have_account;

  /// No description provided for @sign_up.
  ///
  /// In en, this message translates to:
  /// **'Sign Up'**
  String get sign_up;

  /// No description provided for @forget_password.
  ///
  /// In en, this message translates to:
  /// **'Forget password?'**
  String get forget_password;

  /// No description provided for @email_error_msg.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid email'**
  String get email_error_msg;

  /// No description provided for @password_error_msg.
  ///
  /// In en, this message translates to:
  /// **'Password must be at least 8 characters'**
  String get password_error_msg;

  /// No description provided for @forbidden_exception.
  ///
  /// In en, this message translates to:
  /// **'Forbidden exception'**
  String get forbidden_exception;

  /// No description provided for @unknown_exception.
  ///
  /// In en, this message translates to:
  /// **'unknown exception'**
  String get unknown_exception;

  /// No description provided for @no_found_exception.
  ///
  /// In en, this message translates to:
  /// **'Not Founded!'**
  String get no_found_exception;

  /// No description provided for @internal_server_error.
  ///
  /// In en, this message translates to:
  /// **'internal server exception'**
  String get internal_server_error;

  /// No description provided for @unauthorized_exception.
  ///
  /// In en, this message translates to:
  /// **'Session is expired, please login again!'**
  String get unauthorized_exception;

  /// No description provided for @limit_exception.
  ///
  /// In en, this message translates to:
  /// **'Limit exception'**
  String get limit_exception;

  /// No description provided for @record_exception.
  ///
  /// In en, this message translates to:
  /// **'Record Expired exception'**
  String get record_exception;

  /// No description provided for @not_found_exception.
  ///
  /// In en, this message translates to:
  /// **'Not Found Exception exception'**
  String get not_found_exception;

  /// No description provided for @cant_reach_exception.
  ///
  /// In en, this message translates to:
  /// **'No internet connection. Check it and try again.'**
  String get cant_reach_exception;

  /// No description provided for @conflict_exception.
  ///
  /// In en, this message translates to:
  /// **'Conflict exception'**
  String get conflict_exception;

  /// No description provided for @dialog_msg_some_thing_went_wrong.
  ///
  /// In en, this message translates to:
  /// **'Something wrong happened!'**
  String get dialog_msg_some_thing_went_wrong;

  /// No description provided for @dialog_msg_sorry.
  ///
  /// In en, this message translates to:
  /// **'Sorry'**
  String get dialog_msg_sorry;

  /// No description provided for @location_exception.
  ///
  /// In en, this message translates to:
  /// **'Unable to reach your location'**
  String get location_exception;

  /// No description provided for @location_permission_exception.
  ///
  /// In en, this message translates to:
  /// **'Please, give permission to select your location'**
  String get location_permission_exception;

  /// No description provided for @button_ok.
  ///
  /// In en, this message translates to:
  /// **'OK'**
  String get button_ok;

  /// No description provided for @button_yes.
  ///
  /// In en, this message translates to:
  /// **'Yes'**
  String get button_yes;

  /// No description provided for @button_no.
  ///
  /// In en, this message translates to:
  /// **'No'**
  String get button_no;

  /// No description provided for @cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancel;

  /// No description provided for @auth_enter_failure.
  ///
  /// In en, this message translates to:
  /// **'Incorrect credentials, Please try again'**
  String get auth_enter_failure;

  /// No description provided for @home_logout_title.
  ///
  /// In en, this message translates to:
  /// **'Sign out'**
  String get home_logout_title;

  /// No description provided for @home_logout_confirm_msg.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you are Signed out?'**
  String get home_logout_confirm_msg;

  /// No description provided for @home_logout_confirm_slogo.
  ///
  /// In en, this message translates to:
  /// **'Logout from app'**
  String get home_logout_confirm_slogo;

  /// No description provided for @lbl_delete_account.
  ///
  /// In en, this message translates to:
  /// **'Delete account'**
  String get lbl_delete_account;

  /// No description provided for @delete_account_confirmation_message.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to permanently delete your account?'**
  String get delete_account_confirmation_message;

  /// No description provided for @delete_account_permanently.
  ///
  /// In en, this message translates to:
  /// **'Delete permanently'**
  String get delete_account_permanently;

  /// No description provided for @nav_home.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get nav_home;

  /// No description provided for @nav_requests.
  ///
  /// In en, this message translates to:
  /// **'Requests'**
  String get nav_requests;

  /// No description provided for @nav_notifications.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get nav_notifications;

  /// No description provided for @nav_support.
  ///
  /// In en, this message translates to:
  /// **'Support'**
  String get nav_support;

  /// No description provided for @nav_profile.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get nav_profile;

  /// No description provided for @nav_scan.
  ///
  /// In en, this message translates to:
  /// **'Scan'**
  String get nav_scan;

  /// No description provided for @nav_orders.
  ///
  /// In en, this message translates to:
  /// **'Orders'**
  String get nav_orders;

  /// No description provided for @nav_stats.
  ///
  /// In en, this message translates to:
  /// **'Stats'**
  String get nav_stats;

  /// No description provided for @nav_teams.
  ///
  /// In en, this message translates to:
  /// **'Teams'**
  String get nav_teams;

  /// No description provided for @nav_tasks.
  ///
  /// In en, this message translates to:
  /// **'Tasks'**
  String get nav_tasks;

  /// No description provided for @nav_analytics.
  ///
  /// In en, this message translates to:
  /// **'Analytics'**
  String get nav_analytics;

  /// No description provided for @nav_sites.
  ///
  /// In en, this message translates to:
  /// **'Sites'**
  String get nav_sites;

  /// No description provided for @nav_settings.
  ///
  /// In en, this message translates to:
  /// **'Settings'**
  String get nav_settings;

  /// No description provided for @nav_assets.
  ///
  /// In en, this message translates to:
  /// **'Assets'**
  String get nav_assets;

  /// No description provided for @nav_reports.
  ///
  /// In en, this message translates to:
  /// **'Reports'**
  String get nav_reports;

  /// No description provided for @new_request.
  ///
  /// In en, this message translates to:
  /// **'New Request'**
  String get new_request;

  /// No description provided for @create_request.
  ///
  /// In en, this message translates to:
  /// **'Create Request'**
  String get create_request;

  /// No description provided for @today.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get today;

  /// No description provided for @pending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get pending;

  /// No description provided for @done.
  ///
  /// In en, this message translates to:
  /// **'Done'**
  String get done;

  /// No description provided for @waiting_parts.
  ///
  /// In en, this message translates to:
  /// **'Waiting Parts'**
  String get waiting_parts;

  /// No description provided for @my_requests.
  ///
  /// In en, this message translates to:
  /// **'My Requests'**
  String get my_requests;

  /// No description provided for @view_all.
  ///
  /// In en, this message translates to:
  /// **'View All'**
  String get view_all;

  /// No description provided for @continue_lbl.
  ///
  /// In en, this message translates to:
  /// **'Continue'**
  String get continue_lbl;

  /// No description provided for @submit_request.
  ///
  /// In en, this message translates to:
  /// **'Submit Request'**
  String get submit_request;

  /// No description provided for @category.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get category;

  /// No description provided for @issueDescription.
  ///
  /// In en, this message translates to:
  /// **'Issue Description'**
  String get issueDescription;

  /// No description provided for @describeIssue.
  ///
  /// In en, this message translates to:
  /// **'Describe the issue...'**
  String get describeIssue;

  /// No description provided for @location.
  ///
  /// In en, this message translates to:
  /// **'Location'**
  String get location;

  /// No description provided for @roomFloorBuilding.
  ///
  /// In en, this message translates to:
  /// **'Room / Floor / Building'**
  String get roomFloorBuilding;

  /// No description provided for @priority.
  ///
  /// In en, this message translates to:
  /// **'Priority'**
  String get priority;

  /// No description provided for @low.
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get low;

  /// No description provided for @medium.
  ///
  /// In en, this message translates to:
  /// **'Medium'**
  String get medium;

  /// No description provided for @high.
  ///
  /// In en, this message translates to:
  /// **'High'**
  String get high;

  /// No description provided for @emergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get emergency;

  /// No description provided for @addPhotos.
  ///
  /// In en, this message translates to:
  /// **'Add Photos'**
  String get addPhotos;

  /// No description provided for @photos.
  ///
  /// In en, this message translates to:
  /// **'Photos'**
  String get photos;

  /// No description provided for @tapToUpload.
  ///
  /// In en, this message translates to:
  /// **'Tap to upload photos'**
  String get tapToUpload;

  /// No description provided for @submitRequest.
  ///
  /// In en, this message translates to:
  /// **'Submit Request'**
  String get submitRequest;

  /// No description provided for @select_category.
  ///
  /// In en, this message translates to:
  /// **'Select Category'**
  String get select_category;

  /// No description provided for @select_sub_category.
  ///
  /// In en, this message translates to:
  /// **'Select Category Type'**
  String get select_sub_category;

  /// No description provided for @capture_image.
  ///
  /// In en, this message translates to:
  /// **'Take Photo'**
  String get capture_image;

  /// No description provided for @open_gallery.
  ///
  /// In en, this message translates to:
  /// **'Open Gallery'**
  String get open_gallery;

  /// No description provided for @select_category_type_message.
  ///
  /// In en, this message translates to:
  /// **'Select Category Type'**
  String get select_category_type_message;

  /// No description provided for @enter_description_message.
  ///
  /// In en, this message translates to:
  /// **'Please enter description'**
  String get enter_description_message;

  /// No description provided for @enter_location_message.
  ///
  /// In en, this message translates to:
  /// **'Please enter Location'**
  String get enter_location_message;

  /// No description provided for @select_priority_message.
  ///
  /// In en, this message translates to:
  /// **'Please select the priority'**
  String get select_priority_message;

  /// No description provided for @select_photo_message.
  ///
  /// In en, this message translates to:
  /// **'Please select at least one photo'**
  String get select_photo_message;

  /// No description provided for @request_created_message.
  ///
  /// In en, this message translates to:
  /// **'Request is Created successfully'**
  String get request_created_message;

  /// No description provided for @request_details.
  ///
  /// In en, this message translates to:
  /// **'Request Details'**
  String get request_details;

  /// No description provided for @created.
  ///
  /// In en, this message translates to:
  /// **'Created'**
  String get created;

  /// No description provided for @description.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get description;

  /// No description provided for @assign_to.
  ///
  /// In en, this message translates to:
  /// **'Assign To'**
  String get assign_to;

  /// No description provided for @timeline.
  ///
  /// In en, this message translates to:
  /// **'Timeline'**
  String get timeline;

  /// No description provided for @create_account.
  ///
  /// In en, this message translates to:
  /// **'Create Account'**
  String get create_account;

  /// No description provided for @file_account_info.
  ///
  /// In en, this message translates to:
  /// **'Fill in your details to get started'**
  String get file_account_info;

  /// No description provided for @full_name.
  ///
  /// In en, this message translates to:
  /// **'Full Name'**
  String get full_name;

  /// No description provided for @enter_full_name.
  ///
  /// In en, this message translates to:
  /// **'Enter your full name'**
  String get enter_full_name;

  /// No description provided for @phone_number.
  ///
  /// In en, this message translates to:
  /// **'Phone Number (Optional)'**
  String get phone_number;

  /// No description provided for @confirm_password.
  ///
  /// In en, this message translates to:
  /// **'Confirm Password'**
  String get confirm_password;

  /// No description provided for @create_password.
  ///
  /// In en, this message translates to:
  /// **'Create a password'**
  String get create_password;

  /// No description provided for @phone_is_required.
  ///
  /// In en, this message translates to:
  /// **'Phone number is required'**
  String get phone_is_required;

  /// No description provided for @phone_is_invalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid Egyptian phone number'**
  String get phone_is_invalid;

  /// No description provided for @full_name_required.
  ///
  /// In en, this message translates to:
  /// **'Full name is required'**
  String get full_name_required;

  /// No description provided for @full_name_invalid.
  ///
  /// In en, this message translates to:
  /// **'Please enter your full name (first and last name)'**
  String get full_name_invalid;

  /// No description provided for @full_name_letters_only.
  ///
  /// In en, this message translates to:
  /// **'Name can only contain letters'**
  String get full_name_letters_only;

  /// No description provided for @full_name_too_short.
  ///
  /// In en, this message translates to:
  /// **'Name is too short'**
  String get full_name_too_short;

  /// No description provided for @select_role.
  ///
  /// In en, this message translates to:
  /// **'Select Role'**
  String get select_role;

  /// No description provided for @should_select_role.
  ///
  /// In en, this message translates to:
  /// **'You should select a role'**
  String get should_select_role;

  /// No description provided for @password_confirm_not_matched.
  ///
  /// In en, this message translates to:
  /// **'Confirm password is not matched'**
  String get password_confirm_not_matched;

  /// No description provided for @select_site.
  ///
  /// In en, this message translates to:
  /// **'Select Your Site'**
  String get select_site;

  /// No description provided for @choose_site_slogo.
  ///
  /// In en, this message translates to:
  /// **'Choose the site you want to be associated with. Your request will be sent to the site admin for approval.'**
  String get choose_site_slogo;

  /// No description provided for @pending_approval.
  ///
  /// In en, this message translates to:
  /// **'Pending Approval'**
  String get pending_approval;

  /// No description provided for @account_under_review.
  ///
  /// In en, this message translates to:
  /// **'Your account is under review'**
  String get account_under_review;

  /// No description provided for @approval_message.
  ///
  /// In en, this message translates to:
  /// **'The site admin will approve your request shortly'**
  String get approval_message;

  /// No description provided for @account_details.
  ///
  /// In en, this message translates to:
  /// **'Account Details'**
  String get account_details;

  /// No description provided for @site.
  ///
  /// In en, this message translates to:
  /// **'Site'**
  String get site;

  /// No description provided for @requested_role.
  ///
  /// In en, this message translates to:
  /// **'Requested Role'**
  String get requested_role;

  /// No description provided for @status.
  ///
  /// In en, this message translates to:
  /// **'Status'**
  String get status;

  /// No description provided for @back_to_login.
  ///
  /// In en, this message translates to:
  /// **'Back to Login'**
  String get back_to_login;

  /// No description provided for @search_hint.
  ///
  /// In en, this message translates to:
  /// **'Search requests...'**
  String get search_hint;

  /// No description provided for @filter.
  ///
  /// In en, this message translates to:
  /// **'Filter'**
  String get filter;

  /// No description provided for @filter_by_status.
  ///
  /// In en, this message translates to:
  /// **'Filter by Status'**
  String get filter_by_status;

  /// No description provided for @apply.
  ///
  /// In en, this message translates to:
  /// **'Apply'**
  String get apply;

  /// No description provided for @clear.
  ///
  /// In en, this message translates to:
  /// **'Clear'**
  String get clear;

  /// No description provided for @retry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get retry;

  /// No description provided for @no_orders_found.
  ///
  /// In en, this message translates to:
  /// **'No requests Found'**
  String get no_orders_found;

  /// No description provided for @loading.
  ///
  /// In en, this message translates to:
  /// **'Loading...'**
  String get loading;

  /// No description provided for @error_occurred.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong. Please try again.'**
  String get error_occurred;

  /// No description provided for @technician.
  ///
  /// In en, this message translates to:
  /// **'Maintenance Technician'**
  String get technician;

  /// No description provided for @lbl_terms.
  ///
  /// In en, this message translates to:
  /// **'Terms & Conditions'**
  String get lbl_terms;

  /// No description provided for @lbl_auth.
  ///
  /// In en, this message translates to:
  /// **'Authentication & Security'**
  String get lbl_auth;

  /// No description provided for @lbl_change_language.
  ///
  /// In en, this message translates to:
  /// **'Change Language'**
  String get lbl_change_language;

  /// No description provided for @assigned_tasks.
  ///
  /// In en, this message translates to:
  /// **'Assigned Tasks'**
  String get assigned_tasks;

  /// No description provided for @incident_report.
  ///
  /// In en, this message translates to:
  /// **'Incident Report'**
  String get incident_report;

  /// No description provided for @create_incident_report.
  ///
  /// In en, this message translates to:
  /// **'Create Incident Report'**
  String get create_incident_report;

  /// No description provided for @performance_statistics.
  ///
  /// In en, this message translates to:
  /// **'Performance Statistics'**
  String get performance_statistics;

  /// No description provided for @this_month.
  ///
  /// In en, this message translates to:
  /// **'This Month'**
  String get this_month;

  /// No description provided for @total_tasks.
  ///
  /// In en, this message translates to:
  /// **'Total Tasks'**
  String get total_tasks;

  /// No description provided for @completed.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get completed;

  /// No description provided for @avg_time.
  ///
  /// In en, this message translates to:
  /// **'Avg. Time'**
  String get avg_time;

  /// No description provided for @tasks_by_type.
  ///
  /// In en, this message translates to:
  /// **'Tasks by Type'**
  String get tasks_by_type;

  /// No description provided for @ppm.
  ///
  /// In en, this message translates to:
  /// **'PPM'**
  String get ppm;

  /// No description provided for @ppm_plans.
  ///
  /// In en, this message translates to:
  /// **'PPM Plans'**
  String get ppm_plans;

  /// No description provided for @corrective.
  ///
  /// In en, this message translates to:
  /// **'Corrective'**
  String get corrective;

  /// No description provided for @scan_qR.
  ///
  /// In en, this message translates to:
  /// **'Scan QR'**
  String get scan_qR;

  /// No description provided for @start_work.
  ///
  /// In en, this message translates to:
  /// **'Start work'**
  String get start_work;

  /// No description provided for @my_orders.
  ///
  /// In en, this message translates to:
  /// **'My Orders'**
  String get my_orders;

  /// No description provided for @view_tasks.
  ///
  /// In en, this message translates to:
  /// **'View tasks'**
  String get view_tasks;

  /// No description provided for @scan_qr_code.
  ///
  /// In en, this message translates to:
  /// **'Scan QR Code'**
  String get scan_qr_code;

  /// No description provided for @scan_hint.
  ///
  /// In en, this message translates to:
  /// **'Point your camera at a QR code'**
  String get scan_hint;

  /// No description provided for @code_detected.
  ///
  /// In en, this message translates to:
  /// **'Code detected'**
  String get code_detected;

  /// No description provided for @proceed.
  ///
  /// In en, this message translates to:
  /// **'Proceed'**
  String get proceed;

  /// No description provided for @scan_again.
  ///
  /// In en, this message translates to:
  /// **'Scan Again'**
  String get scan_again;

  /// No description provided for @start_scan.
  ///
  /// In en, this message translates to:
  /// **'Start Scan'**
  String get start_scan;

  /// No description provided for @camera_will_open_auto.
  ///
  /// In en, this message translates to:
  /// **'Camera will open automatically'**
  String get camera_will_open_auto;

  /// No description provided for @recent_completions.
  ///
  /// In en, this message translates to:
  /// **'Recent Completions'**
  String get recent_completions;

  /// No description provided for @work_type.
  ///
  /// In en, this message translates to:
  /// **'Work Type'**
  String get work_type;

  /// No description provided for @service_type.
  ///
  /// In en, this message translates to:
  /// **'Service Type'**
  String get service_type;

  /// No description provided for @asset_equipment.
  ///
  /// In en, this message translates to:
  /// **'Asset / Equipment'**
  String get asset_equipment;

  /// No description provided for @order_details.
  ///
  /// In en, this message translates to:
  /// **'Order Details'**
  String get order_details;

  /// No description provided for @all.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get all;

  /// No description provided for @complete_order.
  ///
  /// In en, this message translates to:
  /// **'Complete Order'**
  String get complete_order;

  /// No description provided for @add_note.
  ///
  /// In en, this message translates to:
  /// **'Add Note'**
  String get add_note;

  /// No description provided for @capture_photo.
  ///
  /// In en, this message translates to:
  /// **'Capture Photo'**
  String get capture_photo;

  /// No description provided for @report_issue.
  ///
  /// In en, this message translates to:
  /// **'Report Issue'**
  String get report_issue;

  /// No description provided for @report_issue_message.
  ///
  /// In en, this message translates to:
  /// **'The issue has been reported'**
  String get report_issue_message;

  /// No description provided for @reason.
  ///
  /// In en, this message translates to:
  /// **'Reason'**
  String get reason;

  /// No description provided for @remark.
  ///
  /// In en, this message translates to:
  /// **'Remarks'**
  String get remark;

  /// No description provided for @enter_details.
  ///
  /// In en, this message translates to:
  /// **'Enter details'**
  String get enter_details;

  /// No description provided for @submit.
  ///
  /// In en, this message translates to:
  /// **'Submit'**
  String get submit;

  /// No description provided for @severity.
  ///
  /// In en, this message translates to:
  /// **'Severity'**
  String get severity;

  /// No description provided for @incident_type.
  ///
  /// In en, this message translates to:
  /// **'Incident Type'**
  String get incident_type;

  /// No description provided for @what_happened.
  ///
  /// In en, this message translates to:
  /// **'What Happened?'**
  String get what_happened;

  /// No description provided for @describe_incident.
  ///
  /// In en, this message translates to:
  /// **'Describe the incident in detail...'**
  String get describe_incident;

  /// No description provided for @location_place_holder.
  ///
  /// In en, this message translates to:
  /// **'Alexandria Industrial Park - Building'**
  String get location_place_holder;

  /// No description provided for @assign_task.
  ///
  /// In en, this message translates to:
  /// **'Assign Task'**
  String get assign_task;

  /// No description provided for @team_status.
  ///
  /// In en, this message translates to:
  /// **'Team Status'**
  String get team_status;

  /// No description provided for @unassigned.
  ///
  /// In en, this message translates to:
  /// **'Unassigned'**
  String get unassigned;

  /// No description provided for @dashboard.
  ///
  /// In en, this message translates to:
  /// **'Dashboard'**
  String get dashboard;

  /// No description provided for @unassigned_tasks.
  ///
  /// In en, this message translates to:
  /// **'Unassigned Tasks'**
  String get unassigned_tasks;

  /// No description provided for @team_members.
  ///
  /// In en, this message translates to:
  /// **'Team Members'**
  String get team_members;

  /// No description provided for @open_tasks.
  ///
  /// In en, this message translates to:
  /// **'Open Tasks'**
  String get open_tasks;

  /// No description provided for @team_performance.
  ///
  /// In en, this message translates to:
  /// **'Team Performance'**
  String get team_performance;

  /// No description provided for @success_rate.
  ///
  /// In en, this message translates to:
  /// **'Success Rate'**
  String get success_rate;

  /// No description provided for @on_time.
  ///
  /// In en, this message translates to:
  /// **'On Time:'**
  String get on_time;

  /// No description provided for @delayed.
  ///
  /// In en, this message translates to:
  /// **'Delayed:'**
  String get delayed;

  /// No description provided for @task_details.
  ///
  /// In en, this message translates to:
  /// **'Task Details'**
  String get task_details;

  /// No description provided for @task_id.
  ///
  /// In en, this message translates to:
  /// **'Task ID'**
  String get task_id;

  /// No description provided for @select_technician.
  ///
  /// In en, this message translates to:
  /// **'Select Technician'**
  String get select_technician;

  /// No description provided for @task_is_assigned_successfully.
  ///
  /// In en, this message translates to:
  /// **'The task is assigned successfully'**
  String get task_is_assigned_successfully;

  /// No description provided for @recent_activity.
  ///
  /// In en, this message translates to:
  /// **'Recent Activity'**
  String get recent_activity;

  /// No description provided for @total_assets.
  ///
  /// In en, this message translates to:
  /// **'Total Assets'**
  String get total_assets;

  /// No description provided for @active_ppms.
  ///
  /// In en, this message translates to:
  /// **'Active PPMs'**
  String get active_ppms;

  /// No description provided for @year_to_date.
  ///
  /// In en, this message translates to:
  /// **'Year to Date'**
  String get year_to_date;

  /// No description provided for @completion_rate.
  ///
  /// In en, this message translates to:
  /// **'Completion Rate'**
  String get completion_rate;

  /// No description provided for @avg_response.
  ///
  /// In en, this message translates to:
  /// **'Avg Response'**
  String get avg_response;

  /// No description provided for @uptime.
  ///
  /// In en, this message translates to:
  /// **'Uptime'**
  String get uptime;

  /// No description provided for @work_distribution.
  ///
  /// In en, this message translates to:
  /// **'Work Distribution'**
  String get work_distribution;

  /// No description provided for @preventive_maintenance.
  ///
  /// In en, this message translates to:
  /// **'Preventive Maintenance'**
  String get preventive_maintenance;

  /// No description provided for @corrective_maintenance.
  ///
  /// In en, this message translates to:
  /// **'Corrective Maintenance'**
  String get corrective_maintenance;

  /// No description provided for @cost_trends.
  ///
  /// In en, this message translates to:
  /// **'Cost Trends'**
  String get cost_trends;

  /// No description provided for @parts_materials.
  ///
  /// In en, this message translates to:
  /// **'Parts & Materials'**
  String get parts_materials;

  /// No description provided for @eGP.
  ///
  /// In en, this message translates to:
  /// **'{data} EGP'**
  String eGP(Object data);

  /// No description provided for @labor.
  ///
  /// In en, this message translates to:
  /// **'Labor'**
  String get labor;

  /// No description provided for @last_maintennace.
  ///
  /// In en, this message translates to:
  /// **'Last Maintenance:'**
  String get last_maintennace;

  /// No description provided for @due_this_week.
  ///
  /// In en, this message translates to:
  /// **'Due This Week'**
  String get due_this_week;

  /// No description provided for @upcoming.
  ///
  /// In en, this message translates to:
  /// **'Upcoming'**
  String get upcoming;

  /// No description provided for @due.
  ///
  /// In en, this message translates to:
  /// **'Due'**
  String get due;

  /// No description provided for @current_password.
  ///
  /// In en, this message translates to:
  /// **'Current Password'**
  String get current_password;

  /// No description provided for @new_password.
  ///
  /// In en, this message translates to:
  /// **'New Password'**
  String get new_password;

  /// No description provided for @enter_current_password.
  ///
  /// In en, this message translates to:
  /// **'Enter current password'**
  String get enter_current_password;

  /// No description provided for @enter_new_password.
  ///
  /// In en, this message translates to:
  /// **'Enter new password'**
  String get enter_new_password;

  /// No description provided for @enter_confirm_password.
  ///
  /// In en, this message translates to:
  /// **'Confirm your password'**
  String get enter_confirm_password;

  /// No description provided for @password_min_length.
  ///
  /// In en, this message translates to:
  /// **'Password must be at least 8 characters'**
  String get password_min_length;

  /// No description provided for @password_not_match.
  ///
  /// In en, this message translates to:
  /// **'Passwords do not match'**
  String get password_not_match;

  /// No description provided for @password_changed_success.
  ///
  /// In en, this message translates to:
  /// **'Password changed successfully'**
  String get password_changed_success;

  /// No description provided for @operationsOverview.
  ///
  /// In en, this message translates to:
  /// **'Operations Overview'**
  String get operationsOverview;

  /// No description provided for @completed_this_month.
  ///
  /// In en, this message translates to:
  /// **'Completed this Month'**
  String get completed_this_month;

  /// No description provided for @activeUsers.
  ///
  /// In en, this message translates to:
  /// **'Active Users'**
  String get activeUsers;

  /// No description provided for @activeAssets.
  ///
  /// In en, this message translates to:
  /// **'Active Assets'**
  String get activeAssets;

  /// No description provided for @monthlyTrends.
  ///
  /// In en, this message translates to:
  /// **'Monthly Trends'**
  String get monthlyTrends;

  /// No description provided for @site_performance.
  ///
  /// In en, this message translates to:
  /// **'Site Performance'**
  String get site_performance;

  /// No description provided for @building.
  ///
  /// In en, this message translates to:
  /// **'Building'**
  String get building;

  /// No description provided for @floor.
  ///
  /// In en, this message translates to:
  /// **'Floor'**
  String get floor;

  /// No description provided for @department.
  ///
  /// In en, this message translates to:
  /// **'Department'**
  String get department;

  /// No description provided for @selectDepartment.
  ///
  /// In en, this message translates to:
  /// **'Select Department'**
  String get selectDepartment;

  /// No description provided for @select_department_message.
  ///
  /// In en, this message translates to:
  /// **'Please select a department'**
  String get select_department_message;

  /// No description provided for @select_category_message.
  ///
  /// In en, this message translates to:
  /// **'Please select a category'**
  String get select_category_message;

  /// No description provided for @contact_information.
  ///
  /// In en, this message translates to:
  /// **'Contact Information'**
  String get contact_information;

  /// No description provided for @termsAndConditions.
  ///
  /// In en, this message translates to:
  /// **'Terms & Conditions'**
  String get termsAndConditions;

  /// No description provided for @lastUpdated.
  ///
  /// In en, this message translates to:
  /// **'Last updated: April 27, 2026'**
  String get lastUpdated;

  /// No description provided for @termsIntro.
  ///
  /// In en, this message translates to:
  /// **'Welcome to Tameer Facilities Management System. By accessing or using our services, you agree to be bound by these Terms and Conditions.'**
  String get termsIntro;

  /// No description provided for @section1Title.
  ///
  /// In en, this message translates to:
  /// **'1. Acceptance of Terms'**
  String get section1Title;

  /// No description provided for @section1Body.
  ///
  /// In en, this message translates to:
  /// **'By creating an account and using Tameer, you acknowledge that you have read, understood, and agree to be bound by these Terms and Conditions and our Privacy Policy.'**
  String get section1Body;

  /// No description provided for @section2Title.
  ///
  /// In en, this message translates to:
  /// **'2. User Accounts'**
  String get section2Title;

  /// No description provided for @section2Body.
  ///
  /// In en, this message translates to:
  /// **'You are responsible for maintaining the confidentiality of your account credentials. You agree to:'**
  String get section2Body;

  /// No description provided for @section2Bullet1.
  ///
  /// In en, this message translates to:
  /// **'Provide accurate and complete information'**
  String get section2Bullet1;

  /// No description provided for @section2Bullet2.
  ///
  /// In en, this message translates to:
  /// **'Keep your password secure and confidential'**
  String get section2Bullet2;

  /// No description provided for @section2Bullet3.
  ///
  /// In en, this message translates to:
  /// **'Notify us immediately of any unauthorized access'**
  String get section2Bullet3;

  /// No description provided for @section2Bullet4.
  ///
  /// In en, this message translates to:
  /// **'Accept responsibility for all activities under your account'**
  String get section2Bullet4;

  /// No description provided for @section3Title.
  ///
  /// In en, this message translates to:
  /// **'3. Permitted Use'**
  String get section3Title;

  /// No description provided for @section3Body.
  ///
  /// In en, this message translates to:
  /// **'Tameer is designed for facilities management purposes only. You agree not to use the service for any unlawful purpose or in any way that could damage, disable, or impair the service.'**
  String get section3Body;

  /// No description provided for @section4Title.
  ///
  /// In en, this message translates to:
  /// **'4. Data Privacy'**
  String get section4Title;

  /// No description provided for @section4Body.
  ///
  /// In en, this message translates to:
  /// **'We collect and process personal data in accordance with our Privacy Policy. By using Tameer, you consent to such processing and you warrant that all data provided by you is accurate.'**
  String get section4Body;

  /// No description provided for @section5Title.
  ///
  /// In en, this message translates to:
  /// **'5. Service Availability'**
  String get section5Title;

  /// No description provided for @section5Body.
  ///
  /// In en, this message translates to:
  /// **'We strive to maintain continuous service availability but do not guarantee uninterrupted access. We reserve the right to modify or discontinue the service at any time without notice.'**
  String get section5Body;

  /// No description provided for @section6Title.
  ///
  /// In en, this message translates to:
  /// **'6. Intellectual Property'**
  String get section6Title;

  /// No description provided for @section6Body.
  ///
  /// In en, this message translates to:
  /// **'All content, features, and functionality of Tameer are owned by us and protected by international copyright, trademark, and other intellectual property laws.'**
  String get section6Body;

  /// No description provided for @section7Title.
  ///
  /// In en, this message translates to:
  /// **'7. Limitation of Liability'**
  String get section7Title;

  /// No description provided for @section7Body.
  ///
  /// In en, this message translates to:
  /// **'To the maximum extent permitted by law, Tameer shall not be liable for any indirect, incidental, special, consequential, or punitive damages resulting from your use of the service.'**
  String get section7Body;

  /// No description provided for @section8Title.
  ///
  /// In en, this message translates to:
  /// **'8. Termination'**
  String get section8Title;

  /// No description provided for @section8Body.
  ///
  /// In en, this message translates to:
  /// **'We reserve the right to terminate or suspend your account immediately, without prior notice, for any breach of these Terms and Conditions.'**
  String get section8Body;

  /// No description provided for @section9Title.
  ///
  /// In en, this message translates to:
  /// **'9. Changes to Terms'**
  String get section9Title;

  /// No description provided for @section9Body.
  ///
  /// In en, this message translates to:
  /// **'We may revise these Terms and Conditions from time to time. The most current version will always be posted on our platform. Continued use after changes constitutes acceptance of the new terms.'**
  String get section9Body;

  /// No description provided for @section10Title.
  ///
  /// In en, this message translates to:
  /// **'10. Contact Information'**
  String get section10Title;

  /// No description provided for @section10Body.
  ///
  /// In en, this message translates to:
  /// **'If you have questions about these Terms and Conditions, please contact us at:'**
  String get section10Body;

  /// No description provided for @contactEmail.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get contactEmail;

  /// No description provided for @contactEmailValue.
  ///
  /// In en, this message translates to:
  /// **'legal@tameer.eg'**
  String get contactEmailValue;

  /// No description provided for @contactPhone.
  ///
  /// In en, this message translates to:
  /// **'Phone'**
  String get contactPhone;

  /// No description provided for @contactPhoneValue.
  ///
  /// In en, this message translates to:
  /// **'+20 2 1234 5678'**
  String get contactPhoneValue;

  /// No description provided for @contactAddress.
  ///
  /// In en, this message translates to:
  /// **'Address'**
  String get contactAddress;

  /// No description provided for @contactAddressValue.
  ///
  /// In en, this message translates to:
  /// **'Cairo, Egypt'**
  String get contactAddressValue;

  /// No description provided for @footerCopyright.
  ///
  /// In en, this message translates to:
  /// **'© 2026 Tameer. All rights reserved.'**
  String get footerCopyright;

  /// No description provided for @forgotPassword.
  ///
  /// In en, this message translates to:
  /// **'Forgot Password?'**
  String get forgotPassword;

  /// No description provided for @forgotPasswordSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Enter your email address and we\'ll send you instructions to reset your password'**
  String get forgotPasswordSubtitle;

  /// No description provided for @emailAddress.
  ///
  /// In en, this message translates to:
  /// **'Email Address'**
  String get emailAddress;

  /// No description provided for @emailHint.
  ///
  /// In en, this message translates to:
  /// **'name@company.com'**
  String get emailHint;

  /// No description provided for @sendResetLink.
  ///
  /// In en, this message translates to:
  /// **'Send Reset Link'**
  String get sendResetLink;

  /// No description provided for @rememberPassword.
  ///
  /// In en, this message translates to:
  /// **'Remember your password?'**
  String get rememberPassword;

  /// No description provided for @signIn.
  ///
  /// In en, this message translates to:
  /// **'Sign In'**
  String get signIn;

  /// No description provided for @resetLinkSent.
  ///
  /// In en, this message translates to:
  /// **'Reset link sent! Check your inbox.'**
  String get resetLinkSent;

  /// No description provided for @assetDetails.
  ///
  /// In en, this message translates to:
  /// **'Asset Details'**
  String get assetDetails;

  /// No description provided for @assetInformation.
  ///
  /// In en, this message translates to:
  /// **'Asset Information'**
  String get assetInformation;

  /// No description provided for @assetId.
  ///
  /// In en, this message translates to:
  /// **'Asset ID'**
  String get assetId;

  /// No description provided for @type.
  ///
  /// In en, this message translates to:
  /// **'Type'**
  String get type;

  /// No description provided for @operational.
  ///
  /// In en, this message translates to:
  /// **'Operational'**
  String get operational;

  /// No description provided for @maintenanceSchedule.
  ///
  /// In en, this message translates to:
  /// **'Maintenance Schedule'**
  String get maintenanceSchedule;

  /// No description provided for @lastMaintenance.
  ///
  /// In en, this message translates to:
  /// **'Last Maintenance'**
  String get lastMaintenance;

  /// No description provided for @nextMaintenance.
  ///
  /// In en, this message translates to:
  /// **'Next Maintenance'**
  String get nextMaintenance;

  /// No description provided for @routineInspectionCompleted.
  ///
  /// In en, this message translates to:
  /// **'Routine inspection completed'**
  String get routineInspectionCompleted;

  /// No description provided for @scheduledPpmService.
  ///
  /// In en, this message translates to:
  /// **'Scheduled PPM service'**
  String get scheduledPpmService;

  /// No description provided for @noWorkOrder.
  ///
  /// In en, this message translates to:
  /// **'No Work Order On This Asset'**
  String get noWorkOrder;

  /// No description provided for @noWorkOrderSubtitle.
  ///
  /// In en, this message translates to:
  /// **'This asset is in good condition with no active work orders'**
  String get noWorkOrderSubtitle;

  /// No description provided for @security.
  ///
  /// In en, this message translates to:
  /// **'Security'**
  String get security;

  /// No description provided for @twoFactorAuth.
  ///
  /// In en, this message translates to:
  /// **'Two-Factor Authentication'**
  String get twoFactorAuth;

  /// No description provided for @twoFactorSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Add an extra layer of security'**
  String get twoFactorSubtitle;

  /// No description provided for @accountCredentials.
  ///
  /// In en, this message translates to:
  /// **'Account Credentials'**
  String get accountCredentials;

  /// No description provided for @passwordLastChanged.
  ///
  /// In en, this message translates to:
  /// **'Last changed 2 months ago'**
  String get passwordLastChanged;

  /// No description provided for @phoneNumber.
  ///
  /// In en, this message translates to:
  /// **'Phone Number'**
  String get phoneNumber;

  /// No description provided for @activeSessions.
  ///
  /// In en, this message translates to:
  /// **'Active Sessions'**
  String get activeSessions;

  /// No description provided for @activeSessionsSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Devices where you\'re currently signed in'**
  String get activeSessionsSubtitle;

  /// No description provided for @current.
  ///
  /// In en, this message translates to:
  /// **'Current'**
  String get current;

  /// No description provided for @revoke.
  ///
  /// In en, this message translates to:
  /// **'Revoke'**
  String get revoke;

  /// No description provided for @lastActiveNow.
  ///
  /// In en, this message translates to:
  /// **'Last active now'**
  String get lastActiveNow;

  /// No description provided for @daysAgo.
  ///
  /// In en, this message translates to:
  /// **'{count} days ago'**
  String daysAgo(Object count);

  /// No description provided for @securityTips.
  ///
  /// In en, this message translates to:
  /// **'Security Tips'**
  String get securityTips;

  /// No description provided for @tip1.
  ///
  /// In en, this message translates to:
  /// **'Use a strong, unique password'**
  String get tip1;

  /// No description provided for @tip2.
  ///
  /// In en, this message translates to:
  /// **'Enable two-factor authentication'**
  String get tip2;

  /// No description provided for @tip3.
  ///
  /// In en, this message translates to:
  /// **'Review active sessions regularly'**
  String get tip3;

  /// No description provided for @tip4.
  ///
  /// In en, this message translates to:
  /// **'Never share your credentials'**
  String get tip4;

  /// No description provided for @onboarding1Title.
  ///
  /// In en, this message translates to:
  /// **'Welcome to Tameer'**
  String get onboarding1Title;

  /// No description provided for @onboarding1Subtitle.
  ///
  /// In en, this message translates to:
  /// **'Your Facility. Your Requests. Powered by us.'**
  String get onboarding1Subtitle;

  /// No description provided for @onboarding1Body.
  ///
  /// In en, this message translates to:
  /// **'Submit maintenance requests and track their progress in real-time, all from your mobile device.'**
  String get onboarding1Body;

  /// No description provided for @onboarding2Title.
  ///
  /// In en, this message translates to:
  /// **'Submit Requests Instantly'**
  String get onboarding2Title;

  /// No description provided for @onboarding2Subtitle.
  ///
  /// In en, this message translates to:
  /// **'Report Issues in Seconds'**
  String get onboarding2Subtitle;

  /// No description provided for @onboarding2Body.
  ///
  /// In en, this message translates to:
  /// **'Select a category, describe the issue, and submit. Our team gets notified immediately.'**
  String get onboarding2Body;

  /// No description provided for @onboarding3Title.
  ///
  /// In en, this message translates to:
  /// **'Track Everything'**
  String get onboarding3Title;

  /// No description provided for @onboarding3Subtitle.
  ///
  /// In en, this message translates to:
  /// **'Real-Time Updates'**
  String get onboarding3Subtitle;

  /// No description provided for @onboarding3Body.
  ///
  /// In en, this message translates to:
  /// **'Get instant notifications when your request is assigned, in progress, or completed.'**
  String get onboarding3Body;

  /// No description provided for @onboarding4Title.
  ///
  /// In en, this message translates to:
  /// **'Ready to Start?'**
  String get onboarding4Title;

  /// No description provided for @onboarding4Subtitle.
  ///
  /// In en, this message translates to:
  /// **'Your Facility Management Partner'**
  String get onboarding4Subtitle;

  /// No description provided for @onboarding4Body.
  ///
  /// In en, this message translates to:
  /// **'Join hundreds of clients using Tameer for seamless facility management.'**
  String get onboarding4Body;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Request Completed'**
  String get statusCompleted;

  /// No description provided for @statusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In Progress'**
  String get statusInProgress;

  /// No description provided for @statusAssigned.
  ///
  /// In en, this message translates to:
  /// **'Assigned'**
  String get statusAssigned;

  /// No description provided for @btnNext.
  ///
  /// In en, this message translates to:
  /// **'Next'**
  String get btnNext;

  /// No description provided for @btnSkip.
  ///
  /// In en, this message translates to:
  /// **'Skip'**
  String get btnSkip;

  /// No description provided for @btnGetStarted.
  ///
  /// In en, this message translates to:
  /// **'Get Started'**
  String get btnGetStarted;

  /// No description provided for @onboardingStaff1Title.
  ///
  /// In en, this message translates to:
  /// **'Welcome to Tameer'**
  String get onboardingStaff1Title;

  /// No description provided for @onboardingStaff1Subtitle.
  ///
  /// In en, this message translates to:
  /// **'Your Work. Your Tools. Powered by us.'**
  String get onboardingStaff1Subtitle;

  /// No description provided for @onboardingStaff1Body.
  ///
  /// In en, this message translates to:
  /// **'Everything you need to manage tasks, track assets, and collaborate with your team.'**
  String get onboardingStaff1Body;

  /// No description provided for @onboardingStaff2Title.
  ///
  /// In en, this message translates to:
  /// **'Scan & Track Assets'**
  String get onboardingStaff2Title;

  /// No description provided for @onboardingStaff2Subtitle.
  ///
  /// In en, this message translates to:
  /// **'QR Code Scanning'**
  String get onboardingStaff2Subtitle;

  /// No description provided for @onboardingStaff2Body.
  ///
  /// In en, this message translates to:
  /// **'Scan any asset to view maintenance history, create work orders, and track service records instantly.'**
  String get onboardingStaff2Body;

  /// No description provided for @onboarding2ScanHint.
  ///
  /// In en, this message translates to:
  /// **'Position QR code within frame'**
  String get onboarding2ScanHint;

  /// No description provided for @onboardingStaff3Title.
  ///
  /// In en, this message translates to:
  /// **'Manage Your Tasks'**
  String get onboardingStaff3Title;

  /// No description provided for @onboardingStaff3Subtitle.
  ///
  /// In en, this message translates to:
  /// **'Real-Time Updates'**
  String get onboardingStaff3Subtitle;

  /// No description provided for @onboardingStaff3Body.
  ///
  /// In en, this message translates to:
  /// **'View assigned tasks, update status, report incidents, and communicate with your team seamlessly.'**
  String get onboardingStaff3Body;

  /// No description provided for @task1Title.
  ///
  /// In en, this message translates to:
  /// **'Fix HVAC System'**
  String get task1Title;

  /// No description provided for @task1Location.
  ///
  /// In en, this message translates to:
  /// **'Building A - Floor 3'**
  String get task1Location;

  /// No description provided for @task2Title.
  ///
  /// In en, this message translates to:
  /// **'Inspect Fire System'**
  String get task2Title;

  /// No description provided for @task2Location.
  ///
  /// In en, this message translates to:
  /// **'Building B - Floor 1'**
  String get task2Location;

  /// No description provided for @task3Title.
  ///
  /// In en, this message translates to:
  /// **'Routine Maintenance'**
  String get task3Title;

  /// No description provided for @task3Location.
  ///
  /// In en, this message translates to:
  /// **'Building C - Rooftop'**
  String get task3Location;

  /// No description provided for @onboardingStaff4Title.
  ///
  /// In en, this message translates to:
  /// **'Ready to Start?'**
  String get onboardingStaff4Title;

  /// No description provided for @onboardingStaff4Subtitle.
  ///
  /// In en, this message translates to:
  /// **'Choose Your Role'**
  String get onboardingStaff4Subtitle;

  /// No description provided for @onboardingStaff4Body.
  ///
  /// In en, this message translates to:
  /// **'Select your role to access your personalized dashboard and start working.'**
  String get onboardingStaff4Body;

  /// No description provided for @roleSupervisor.
  ///
  /// In en, this message translates to:
  /// **'Supervisor'**
  String get roleSupervisor;

  /// No description provided for @roleTechnician.
  ///
  /// In en, this message translates to:
  /// **'Technician'**
  String get roleTechnician;

  /// No description provided for @roleManager.
  ///
  /// In en, this message translates to:
  /// **'Manager'**
  String get roleManager;

  /// No description provided for @roleAdmin.
  ///
  /// In en, this message translates to:
  /// **'Admin'**
  String get roleAdmin;

  /// No description provided for @continueAsTechnician.
  ///
  /// In en, this message translates to:
  /// **'Continue as Technician'**
  String get continueAsTechnician;

  /// No description provided for @continueAsSupervisor.
  ///
  /// In en, this message translates to:
  /// **'Continue as Supervisor'**
  String get continueAsSupervisor;

  /// No description provided for @continueAsManager.
  ///
  /// In en, this message translates to:
  /// **'Continue as Manager'**
  String get continueAsManager;

  /// No description provided for @continueAsAdmin.
  ///
  /// In en, this message translates to:
  /// **'Continue as Admin'**
  String get continueAsAdmin;

  /// No description provided for @forget_password_email_sent.
  ///
  /// In en, this message translates to:
  /// **'Please check your email. A password reset link has been sent successfully.'**
  String get forget_password_email_sent;

  /// No description provided for @loginCodeInstructions.
  ///
  /// In en, this message translates to:
  /// **'Enter the six-digit code sent to your email address.'**
  String get loginCodeInstructions;

  /// No description provided for @loginCodeLabel.
  ///
  /// In en, this message translates to:
  /// **'Verification code'**
  String get loginCodeLabel;

  /// No description provided for @loginCodeLength.
  ///
  /// In en, this message translates to:
  /// **'Enter all six digits.'**
  String get loginCodeLength;

  /// No description provided for @loginCodeVerify.
  ///
  /// In en, this message translates to:
  /// **'Verify'**
  String get loginCodeVerify;

  /// No description provided for @loginCodeResend.
  ///
  /// In en, this message translates to:
  /// **'Send a new code'**
  String get loginCodeResend;

  /// No description provided for @loginCodeBack.
  ///
  /// In en, this message translates to:
  /// **'Back to sign-in'**
  String get loginCodeBack;

  /// No description provided for @loginCodeInvalid.
  ///
  /// In en, this message translates to:
  /// **'The code is incorrect or expired. Try again or request a new code.'**
  String get loginCodeInvalid;

  /// No description provided for @loginCodeLimited.
  ///
  /// In en, this message translates to:
  /// **'Too many requests. Wait before trying again.'**
  String get loginCodeLimited;

  /// No description provided for @loginCodeSent.
  ///
  /// In en, this message translates to:
  /// **'A new code was sent to your email address.'**
  String get loginCodeSent;

  /// No description provided for @loginCodeExpired.
  ///
  /// In en, this message translates to:
  /// **'This sign-in request has expired. Sign in again.'**
  String get loginCodeExpired;

  /// No description provided for @rememberMe.
  ///
  /// In en, this message translates to:
  /// **'Remember me for 30 days'**
  String get rememberMe;

  /// No description provided for @offlineChangesFailed.
  ///
  /// In en, this message translates to:
  /// **'Changes made offline that couldn\'t be sent'**
  String get offlineChangesFailed;

  /// No description provided for @offlineChangesFailedHint.
  ///
  /// In en, this message translates to:
  /// **'The server refused them. Tap to see why, then redo them online.'**
  String get offlineChangesFailedHint;

  /// No description provided for @offlineChangesDismiss.
  ///
  /// In en, this message translates to:
  /// **'Dismiss'**
  String get offlineChangesDismiss;

  /// No description provided for @fieldRequired.
  ///
  /// In en, this message translates to:
  /// **'This field is required'**
  String get fieldRequired;

  /// No description provided for @departmentCategory.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get departmentCategory;

  /// No description provided for @enumAssetStatusOperational.
  ///
  /// In en, this message translates to:
  /// **'Operational'**
  String get enumAssetStatusOperational;

  /// No description provided for @enumAssetStatusUnderMaintenance.
  ///
  /// In en, this message translates to:
  /// **'Under Maintenance'**
  String get enumAssetStatusUnderMaintenance;

  /// No description provided for @enumAssetStatusOffline.
  ///
  /// In en, this message translates to:
  /// **'Offline'**
  String get enumAssetStatusOffline;

  /// No description provided for @enumAssetStatusCritical.
  ///
  /// In en, this message translates to:
  /// **'Critical'**
  String get enumAssetStatusCritical;

  /// No description provided for @enumPpmPlanStatusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get enumPpmPlanStatusActive;

  /// No description provided for @enumPpmPlanStatusPaused.
  ///
  /// In en, this message translates to:
  /// **'Paused'**
  String get enumPpmPlanStatusPaused;

  /// No description provided for @enumPpmPlanStatusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get enumPpmPlanStatusCompleted;

  /// No description provided for @enumPpmPlanStatusDraft.
  ///
  /// In en, this message translates to:
  /// **'Draft'**
  String get enumPpmPlanStatusDraft;

  /// No description provided for @enumIncidentSeverityMinor.
  ///
  /// In en, this message translates to:
  /// **'Minor'**
  String get enumIncidentSeverityMinor;

  /// No description provided for @enumIncidentSeverityModerate.
  ///
  /// In en, this message translates to:
  /// **'Moderate'**
  String get enumIncidentSeverityModerate;

  /// No description provided for @enumIncidentSeveritySerious.
  ///
  /// In en, this message translates to:
  /// **'Serious'**
  String get enumIncidentSeveritySerious;

  /// No description provided for @enumIncidentSeverityCritical.
  ///
  /// In en, this message translates to:
  /// **'Critical'**
  String get enumIncidentSeverityCritical;

  /// No description provided for @enumIncidentClassificationPersonnel.
  ///
  /// In en, this message translates to:
  /// **'Personnel'**
  String get enumIncidentClassificationPersonnel;

  /// No description provided for @enumIncidentClassificationEquipmentAsset.
  ///
  /// In en, this message translates to:
  /// **'Equipment Asset'**
  String get enumIncidentClassificationEquipmentAsset;

  /// No description provided for @enumIncidentClassificationEnvironment.
  ///
  /// In en, this message translates to:
  /// **'Environment'**
  String get enumIncidentClassificationEnvironment;

  /// No description provided for @enumIncidentClassificationProcessDeviation.
  ///
  /// In en, this message translates to:
  /// **'Process Deviation'**
  String get enumIncidentClassificationProcessDeviation;

  /// No description provided for @enumIncidentClassificationPropertyDamage.
  ///
  /// In en, this message translates to:
  /// **'Property Damage'**
  String get enumIncidentClassificationPropertyDamage;

  /// No description provided for @enumIncidentClassificationSecurity.
  ///
  /// In en, this message translates to:
  /// **'Security'**
  String get enumIncidentClassificationSecurity;

  /// No description provided for @enumIncidentClassificationNearMiss.
  ///
  /// In en, this message translates to:
  /// **'Near Miss'**
  String get enumIncidentClassificationNearMiss;

  /// No description provided for @enumUserRoleSuperAdmin.
  ///
  /// In en, this message translates to:
  /// **'Super Admin'**
  String get enumUserRoleSuperAdmin;

  /// No description provided for @enumUserRoleAdmin.
  ///
  /// In en, this message translates to:
  /// **'Admin'**
  String get enumUserRoleAdmin;

  /// No description provided for @enumUserRoleSiteManager.
  ///
  /// In en, this message translates to:
  /// **'Site Manager'**
  String get enumUserRoleSiteManager;

  /// No description provided for @enumUserRoleSupervisor.
  ///
  /// In en, this message translates to:
  /// **'Supervisor'**
  String get enumUserRoleSupervisor;

  /// No description provided for @enumUserRoleTechnician.
  ///
  /// In en, this message translates to:
  /// **'Technician'**
  String get enumUserRoleTechnician;

  /// No description provided for @enumUserRoleClientUser.
  ///
  /// In en, this message translates to:
  /// **'Client User'**
  String get enumUserRoleClientUser;

  /// No description provided for @enumUserStatusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get enumUserStatusActive;

  /// No description provided for @enumUserStatusInactive.
  ///
  /// In en, this message translates to:
  /// **'Inactive'**
  String get enumUserStatusInactive;

  /// No description provided for @enumUserStatusSuspended.
  ///
  /// In en, this message translates to:
  /// **'Suspended'**
  String get enumUserStatusSuspended;

  /// No description provided for @enumWorkOrderStatusSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Submitted'**
  String get enumWorkOrderStatusSubmitted;

  /// No description provided for @enumWorkOrderStatusAssigned.
  ///
  /// In en, this message translates to:
  /// **'Assigned'**
  String get enumWorkOrderStatusAssigned;

  /// No description provided for @enumWorkOrderStatusResponding.
  ///
  /// In en, this message translates to:
  /// **'Responding'**
  String get enumWorkOrderStatusResponding;

  /// No description provided for @enumWorkOrderStatusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In Progress'**
  String get enumWorkOrderStatusInProgress;

  /// No description provided for @enumWorkOrderStatusOnHold.
  ///
  /// In en, this message translates to:
  /// **'On Hold'**
  String get enumWorkOrderStatusOnHold;

  /// No description provided for @enumWorkOrderStatusPendingReview.
  ///
  /// In en, this message translates to:
  /// **'Pending Review'**
  String get enumWorkOrderStatusPendingReview;

  /// No description provided for @enumWorkOrderStatusReassigned.
  ///
  /// In en, this message translates to:
  /// **'Reassigned'**
  String get enumWorkOrderStatusReassigned;

  /// No description provided for @enumWorkOrderStatusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get enumWorkOrderStatusClosed;

  /// No description provided for @enumWorkOrderPriorityEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get enumWorkOrderPriorityEmergency;

  /// No description provided for @enumWorkOrderPriorityHigh.
  ///
  /// In en, this message translates to:
  /// **'High'**
  String get enumWorkOrderPriorityHigh;

  /// No description provided for @enumWorkOrderPriorityMedium.
  ///
  /// In en, this message translates to:
  /// **'Medium'**
  String get enumWorkOrderPriorityMedium;

  /// No description provided for @enumWorkOrderPriorityLow.
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get enumWorkOrderPriorityLow;

  /// No description provided for @enumWorkOrderTypePpm.
  ///
  /// In en, this message translates to:
  /// **'PPM'**
  String get enumWorkOrderTypePpm;

  /// No description provided for @enumWorkOrderTypeCorrective.
  ///
  /// In en, this message translates to:
  /// **'Corrective'**
  String get enumWorkOrderTypeCorrective;

  /// No description provided for @enumServiceTypeMaintenance.
  ///
  /// In en, this message translates to:
  /// **'Maintenance'**
  String get enumServiceTypeMaintenance;

  /// No description provided for @enumServiceTypeCleaning.
  ///
  /// In en, this message translates to:
  /// **'Cleaning'**
  String get enumServiceTypeCleaning;

  /// No description provided for @enumServiceTypePestControl.
  ///
  /// In en, this message translates to:
  /// **'Pest Control'**
  String get enumServiceTypePestControl;

  /// No description provided for @enumServiceTypeLandscape.
  ///
  /// In en, this message translates to:
  /// **'Landscape'**
  String get enumServiceTypeLandscape;

  /// No description provided for @enumServiceTypeSecurity.
  ///
  /// In en, this message translates to:
  /// **'Security'**
  String get enumServiceTypeSecurity;

  /// No description provided for @enumServiceTypeTransportation.
  ///
  /// In en, this message translates to:
  /// **'Transportation'**
  String get enumServiceTypeTransportation;

  /// No description provided for @enumMaintenanceCategoryCivil.
  ///
  /// In en, this message translates to:
  /// **'Civil'**
  String get enumMaintenanceCategoryCivil;

  /// No description provided for @enumMaintenanceCategoryElectrical.
  ///
  /// In en, this message translates to:
  /// **'Electrical'**
  String get enumMaintenanceCategoryElectrical;

  /// No description provided for @enumMaintenanceCategoryMechanical.
  ///
  /// In en, this message translates to:
  /// **'Mechanical'**
  String get enumMaintenanceCategoryMechanical;

  /// No description provided for @enumMaintenanceCategoryPlumbing.
  ///
  /// In en, this message translates to:
  /// **'Plumbing'**
  String get enumMaintenanceCategoryPlumbing;

  /// No description provided for @enumMaintenanceCategoryFireFighting.
  ///
  /// In en, this message translates to:
  /// **'Fire Fighting'**
  String get enumMaintenanceCategoryFireFighting;

  /// No description provided for @enumMaintenanceCategoryFireAlarm.
  ///
  /// In en, this message translates to:
  /// **'Fire Alarm'**
  String get enumMaintenanceCategoryFireAlarm;

  /// No description provided for @enumMaintenanceCategoryHvac.
  ///
  /// In en, this message translates to:
  /// **'HVAC'**
  String get enumMaintenanceCategoryHvac;

  /// No description provided for @frequency.
  ///
  /// In en, this message translates to:
  /// **'Frequency'**
  String get frequency;

  /// No description provided for @enumFrequencyDaily.
  ///
  /// In en, this message translates to:
  /// **'Daily'**
  String get enumFrequencyDaily;

  /// No description provided for @enumFrequencyWeekly.
  ///
  /// In en, this message translates to:
  /// **'Weekly'**
  String get enumFrequencyWeekly;

  /// No description provided for @enumFrequencyMonthly.
  ///
  /// In en, this message translates to:
  /// **'Monthly'**
  String get enumFrequencyMonthly;

  /// No description provided for @enumFrequencyQuarterly.
  ///
  /// In en, this message translates to:
  /// **'Quarterly'**
  String get enumFrequencyQuarterly;

  /// No description provided for @enumFrequencyYearly.
  ///
  /// In en, this message translates to:
  /// **'Yearly'**
  String get enumFrequencyYearly;

  /// No description provided for @machineOptional.
  ///
  /// In en, this message translates to:
  /// **'Machine (optional)'**
  String get machineOptional;

  /// No description provided for @selectMachine.
  ///
  /// In en, this message translates to:
  /// **'Pick from list'**
  String get selectMachine;

  /// No description provided for @changeMachine.
  ///
  /// In en, this message translates to:
  /// **'Change machine'**
  String get changeMachine;

  /// No description provided for @scanMachine.
  ///
  /// In en, this message translates to:
  /// **'Scan'**
  String get scanMachine;

  /// No description provided for @searchMachine.
  ///
  /// In en, this message translates to:
  /// **'Search by serial or name'**
  String get searchMachine;

  /// No description provided for @noMachinesFound.
  ///
  /// In en, this message translates to:
  /// **'No machines found'**
  String get noMachinesFound;

  /// No description provided for @removeMachine.
  ///
  /// In en, this message translates to:
  /// **'Remove machine'**
  String get removeMachine;

  /// No description provided for @machineScanned.
  ///
  /// In en, this message translates to:
  /// **'Scanned'**
  String get machineScanned;

  /// No description provided for @partOfMachine.
  ///
  /// In en, this message translates to:
  /// **'Part of {machine}'**
  String partOfMachine(String machine);

  /// No description provided for @machineNotAtSite.
  ///
  /// In en, this message translates to:
  /// **'No such machine at your site.'**
  String get machineNotAtSite;

  /// No description provided for @invalidMachineQr.
  ///
  /// In en, this message translates to:
  /// **'This QR code is not a machine sticker.'**
  String get invalidMachineQr;

  /// No description provided for @openWorkWarning.
  ///
  /// In en, this message translates to:
  /// **'This machine has work order {number}, which is {status}. You can still send this request, or pick another machine.'**
  String openWorkWarning(String number, String status);

  /// No description provided for @openWorkStatusInProgress.
  ///
  /// In en, this message translates to:
  /// **'in progress'**
  String get openWorkStatusInProgress;

  /// No description provided for @openWorkStatusOnHold.
  ///
  /// In en, this message translates to:
  /// **'on hold'**
  String get openWorkStatusOnHold;

  /// No description provided for @openWorkStatusOpen.
  ///
  /// In en, this message translates to:
  /// **'open'**
  String get openWorkStatusOpen;

  /// No description provided for @machineNote.
  ///
  /// In en, this message translates to:
  /// **'Why wasn\'t the machine scanned?'**
  String get machineNote;

  /// No description provided for @machineNoteHelp.
  ///
  /// In en, this message translates to:
  /// **'This site requires scanning the machine\'s QR sticker. If you picked it from the list, say why (for example a damaged sticker).'**
  String get machineNoteHelp;

  /// No description provided for @machineNotePlaceholder.
  ///
  /// In en, this message translates to:
  /// **'e.g. sticker damaged'**
  String get machineNotePlaceholder;

  /// No description provided for @machineNoteRequired.
  ///
  /// In en, this message translates to:
  /// **'A note is required when the machine is picked from the list on this site.'**
  String get machineNoteRequired;

  /// No description provided for @requestDomain.
  ///
  /// In en, this message translates to:
  /// **'Kind of work'**
  String get requestDomain;

  /// No description provided for @requestDomainFacility.
  ///
  /// In en, this message translates to:
  /// **'Facility'**
  String get requestDomainFacility;

  /// No description provided for @requestDomainIndustrial.
  ///
  /// In en, this message translates to:
  /// **'Industrial'**
  String get requestDomainIndustrial;

  /// No description provided for @requestDomainRequired.
  ///
  /// In en, this message translates to:
  /// **'Choose Facility or Industrial for this request.'**
  String get requestDomainRequired;

  /// No description provided for @machineRequiredIndustrial.
  ///
  /// In en, this message translates to:
  /// **'An Industrial request on this department needs its machine. Pick it from the list or scan it.'**
  String get machineRequiredIndustrial;

  /// No description provided for @machineScanRequired.
  ///
  /// In en, this message translates to:
  /// **'This site requires scanning the machine\'s QR sticker. Tap Scan to choose it.'**
  String get machineScanRequired;

  /// No description provided for @spareParts.
  ///
  /// In en, this message translates to:
  /// **'Spare parts'**
  String get spareParts;

  /// No description provided for @sparePartsCount.
  ///
  /// In en, this message translates to:
  /// **'Spare parts ({count})'**
  String sparePartsCount(int count);

  /// No description provided for @addSparePart.
  ///
  /// In en, this message translates to:
  /// **'Add part'**
  String get addSparePart;

  /// No description provided for @saveSparePart.
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get saveSparePart;

  /// No description provided for @searchSpareParts.
  ///
  /// In en, this message translates to:
  /// **'Search part number or description'**
  String get searchSpareParts;

  /// No description provided for @noSparePartsOnMachine.
  ///
  /// In en, this message translates to:
  /// **'No spare parts on this machine\'s list yet.'**
  String get noSparePartsOnMachine;

  /// No description provided for @sparePartsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the spare parts. Pull to try again.'**
  String get sparePartsLoadFailed;

  /// No description provided for @unknownValue.
  ///
  /// In en, this message translates to:
  /// **'unknown'**
  String get unknownValue;

  /// No description provided for @criticalPart.
  ///
  /// In en, this message translates to:
  /// **'Critical'**
  String get criticalPart;

  /// No description provided for @belowMinStock.
  ///
  /// In en, this message translates to:
  /// **'Below min'**
  String get belowMinStock;

  /// No description provided for @quantityLabel.
  ///
  /// In en, this message translates to:
  /// **'Quantity'**
  String get quantityLabel;

  /// No description provided for @stockLabel.
  ///
  /// In en, this message translates to:
  /// **'Stock / min'**
  String get stockLabel;

  /// No description provided for @suppliersLabel.
  ///
  /// In en, this message translates to:
  /// **'Suppliers'**
  String get suppliersLabel;

  /// No description provided for @partNumberLabel.
  ///
  /// In en, this message translates to:
  /// **'Part number'**
  String get partNumberLabel;

  /// No description provided for @partNumberRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter the part number.'**
  String get partNumberRequired;

  /// No description provided for @makerLabel.
  ///
  /// In en, this message translates to:
  /// **'Maker'**
  String get makerLabel;

  /// No description provided for @descriptionLabel.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get descriptionLabel;

  /// No description provided for @assemblyNoLabel.
  ///
  /// In en, this message translates to:
  /// **'Assembly no.'**
  String get assemblyNoLabel;

  /// No description provided for @positionLabel.
  ///
  /// In en, this message translates to:
  /// **'Position'**
  String get positionLabel;

  /// No description provided for @unitLabel.
  ///
  /// In en, this message translates to:
  /// **'Unit'**
  String get unitLabel;

  /// No description provided for @stockOnHandLabel.
  ///
  /// In en, this message translates to:
  /// **'Stock on hand'**
  String get stockOnHandLabel;

  /// No description provided for @minStockLabel.
  ///
  /// In en, this message translates to:
  /// **'Min stock'**
  String get minStockLabel;

  /// No description provided for @noteLabel.
  ///
  /// In en, this message translates to:
  /// **'Note'**
  String get noteLabel;

  /// No description provided for @emptyStockIsUnknown.
  ///
  /// In en, this message translates to:
  /// **'An empty stock value means unknown, not zero.'**
  String get emptyStockIsUnknown;

  /// No description provided for @sparePartSaveFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t save the part. Try again.'**
  String get sparePartSaveFailed;

  /// No description provided for @machineHasNoPartsList.
  ///
  /// In en, this message translates to:
  /// **'This machine has no spare parts list yet, so no part can be added.'**
  String get machineHasNoPartsList;

  /// No description provided for @setMachineFirst.
  ///
  /// In en, this message translates to:
  /// **'Set the machine on this work order first; parts come from the machine\'s list.'**
  String get setMachineFirst;

  /// No description provided for @pickFromMachineList.
  ///
  /// In en, this message translates to:
  /// **'Pick a part from the machine\'s list'**
  String get pickFromMachineList;

  /// No description provided for @pickPartAndQuantity.
  ///
  /// In en, this message translates to:
  /// **'Pick a part and enter a quantity above 0.'**
  String get pickPartAndQuantity;

  /// No description provided for @alreadyFitted.
  ///
  /// In en, this message translates to:
  /// **'Already fitted'**
  String get alreadyFitted;

  /// No description provided for @recordFittedPart.
  ///
  /// In en, this message translates to:
  /// **'Record fitted part'**
  String get recordFittedPart;

  /// No description provided for @requestPart.
  ///
  /// In en, this message translates to:
  /// **'Request part'**
  String get requestPart;

  /// No description provided for @searchMachineParts.
  ///
  /// In en, this message translates to:
  /// **'Part number, description, assembly or position'**
  String get searchMachineParts;

  /// No description provided for @loadMoreParts.
  ///
  /// In en, this message translates to:
  /// **'Show more ({count} left)'**
  String loadMoreParts(int count);

  /// No description provided for @moreMatchingParts.
  ///
  /// In en, this message translates to:
  /// **'More matches: {count}. Type more to narrow the list.'**
  String moreMatchingParts(int count);

  /// No description provided for @noMatchingParts.
  ///
  /// In en, this message translates to:
  /// **'No part on this machine matches your search.'**
  String get noMatchingParts;

  /// No description provided for @ppmHoldReasonSparePart.
  ///
  /// In en, this message translates to:
  /// **'Waiting for a spare part'**
  String get ppmHoldReasonSparePart;

  /// No description provided for @ppmHoldReasonOther.
  ///
  /// In en, this message translates to:
  /// **'Other reason'**
  String get ppmHoldReasonOther;

  /// No description provided for @ppmHoldExpectedEnd.
  ///
  /// In en, this message translates to:
  /// **'Expected end'**
  String get ppmHoldExpectedEnd;

  /// No description provided for @ppmHoldPickExpectedEnd.
  ///
  /// In en, this message translates to:
  /// **'Pick the expected end'**
  String get ppmHoldPickExpectedEnd;

  /// No description provided for @ppmHoldStopsNow.
  ///
  /// In en, this message translates to:
  /// **'A spare part stops the SLA and due date at once. A supervisor can still reject it.'**
  String get ppmHoldStopsNow;

  /// No description provided for @ppmHoldNeedsApproval.
  ///
  /// In en, this message translates to:
  /// **'Time keeps counting until a supervisor approves this hold. Then it stops from when the hold was asked for.'**
  String get ppmHoldNeedsApproval;

  /// No description provided for @workOnHoldWaiting.
  ///
  /// In en, this message translates to:
  /// **'This work is on hold. A supervisor has to resume it before you can go on.'**
  String get workOnHoldWaiting;

  /// No description provided for @ppmHoldAskMoreTime.
  ///
  /// In en, this message translates to:
  /// **'Ask for more time'**
  String get ppmHoldAskMoreTime;

  /// No description provided for @ppmHoldNewEnd.
  ///
  /// In en, this message translates to:
  /// **'New expected end'**
  String get ppmHoldNewEnd;

  /// No description provided for @ppmHoldMoreTimeSent.
  ///
  /// In en, this message translates to:
  /// **'Your request for more time was sent to the supervisor'**
  String get ppmHoldMoreTimeSent;

  /// No description provided for @orderSentForReview.
  ///
  /// In en, this message translates to:
  /// **'The work is done and sent for review'**
  String get orderSentForReview;

  /// No description provided for @ppmDone.
  ///
  /// In en, this message translates to:
  /// **'The PPM is done and closed'**
  String get ppmDone;

  /// No description provided for @orderSavedOffline.
  ///
  /// In en, this message translates to:
  /// **'Saved on this phone. It will be sent when you are online.'**
  String get orderSavedOffline;

  /// No description provided for @offlineOpTask.
  ///
  /// In en, this message translates to:
  /// **'Tick a task'**
  String get offlineOpTask;

  /// No description provided for @offlineOpComplete.
  ///
  /// In en, this message translates to:
  /// **'Finish the work'**
  String get offlineOpComplete;

  /// No description provided for @offlineOpHold.
  ///
  /// In en, this message translates to:
  /// **'Put on hold'**
  String get offlineOpHold;

  /// No description provided for @offlineOpMoreTime.
  ///
  /// In en, this message translates to:
  /// **'Ask for more time'**
  String get offlineOpMoreTime;

  /// No description provided for @offlineOpStart.
  ///
  /// In en, this message translates to:
  /// **'Start the work'**
  String get offlineOpStart;

  /// No description provided for @offlineOpIncident.
  ///
  /// In en, this message translates to:
  /// **'Incident report'**
  String get offlineOpIncident;

  /// No description provided for @offlineOpScan.
  ///
  /// In en, this message translates to:
  /// **'Scan a QR code'**
  String get offlineOpScan;

  /// No description provided for @completeTasksFirst.
  ///
  /// In en, this message translates to:
  /// **'Please complete the required tasks first'**
  String get completeTasksFirst;

  /// No description provided for @requestMachine.
  ///
  /// In en, this message translates to:
  /// **'Machine'**
  String get requestMachine;

  /// No description provided for @noMachineOnRequest.
  ///
  /// In en, this message translates to:
  /// **'No machine on this request'**
  String get noMachineOnRequest;

  /// No description provided for @machinePicked.
  ///
  /// In en, this message translates to:
  /// **'Picked from the list'**
  String get machinePicked;

  /// No description provided for @saveMachine.
  ///
  /// In en, this message translates to:
  /// **'Save machine'**
  String get saveMachine;

  /// No description provided for @clearRequestMachine.
  ///
  /// In en, this message translates to:
  /// **'Take the machine off this request'**
  String get clearRequestMachine;

  /// No description provided for @machineHasOpenWork.
  ///
  /// In en, this message translates to:
  /// **'This machine already has work order {number}, which is {status}.'**
  String machineHasOpenWork(String number, String status);

  /// No description provided for @counterReadingNow.
  ///
  /// In en, this message translates to:
  /// **'Running hours now (machine counter)'**
  String get counterReadingNow;

  /// No description provided for @counterLastReading.
  ///
  /// In en, this message translates to:
  /// **'Last reading: {value} h'**
  String counterLastReading(String value);

  /// No description provided for @counterReadingRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter the counter reading'**
  String get counterReadingRequired;

  /// No description provided for @counterReadingTooLow.
  ///
  /// In en, this message translates to:
  /// **'The counter can't be lower than the last reading ({value} h)'**
  String counterReadingTooLow(String value);

  /// No description provided for @enumIncidentTypeSlip.
  ///
  /// In en, this message translates to:
  /// **'Slip'**
  String get enumIncidentTypeSlip;

  /// No description provided for @enumIncidentTypeLeak.
  ///
  /// In en, this message translates to:
  /// **'Leak'**
  String get enumIncidentTypeLeak;

  /// No description provided for @enumIncidentTypeFire.
  ///
  /// In en, this message translates to:
  /// **'Fire'**
  String get enumIncidentTypeFire;

  /// No description provided for @enumIncidentTypeTheft.
  ///
  /// In en, this message translates to:
  /// **'Theft'**
  String get enumIncidentTypeTheft;

  /// No description provided for @enumIncidentTypeInjury.
  ///
  /// In en, this message translates to:
  /// **'Injury'**
  String get enumIncidentTypeInjury;

  /// No description provided for @enumIncidentTypeAccident.
  ///
  /// In en, this message translates to:
  /// **'Accident'**
  String get enumIncidentTypeAccident;

  /// No description provided for @enumIncidentTypeNearMiss.
  ///
  /// In en, this message translates to:
  /// **'Near Miss'**
  String get enumIncidentTypeNearMiss;

  /// No description provided for @enumIncidentTypeHazard.
  ///
  /// In en, this message translates to:
  /// **'Hazard'**
  String get enumIncidentTypeHazard;

  /// No description provided for @enumIncidentTypeAlarm.
  ///
  /// In en, this message translates to:
  /// **'Alarm'**
  String get enumIncidentTypeAlarm;

  /// No description provided for @enumIncidentTypeSafetyIncident.
  ///
  /// In en, this message translates to:
  /// **'Safety Incident'**
  String get enumIncidentTypeSafetyIncident;

  /// No description provided for @enumIncidentTypeEnvironmental.
  ///
  /// In en, this message translates to:
  /// **'Environmental'**
  String get enumIncidentTypeEnvironmental;

  /// No description provided for @enumIncidentTypeEquipmentFailure.
  ///
  /// In en, this message translates to:
  /// **'Equipment Failure'**
  String get enumIncidentTypeEquipmentFailure;

  /// No description provided for @enumIncidentTypeProcessDeviation.
  ///
  /// In en, this message translates to:
  /// **'Process Deviation'**
  String get enumIncidentTypeProcessDeviation;

  /// No description provided for @enumIncidentTypePropertyDamage.
  ///
  /// In en, this message translates to:
  /// **'Property Damage'**
  String get enumIncidentTypePropertyDamage;

  /// No description provided for @enumIncidentTypeSecurity.
  ///
  /// In en, this message translates to:
  /// **'Security'**
  String get enumIncidentTypeSecurity;

  /// No description provided for @enumIncidentTypeOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get enumIncidentTypeOther;

  /// No description provided for @incidentClassification.
  ///
  /// In en, this message translates to:
  /// **'Classification'**
  String get incidentClassification;

  /// No description provided for @selectIncidentClassification.
  ///
  /// In en, this message translates to:
  /// **'Please select the classification'**
  String get selectIncidentClassification;

  /// No description provided for @reportPriorityDistribution.
  ///
  /// In en, this message translates to:
  /// **'Priority distribution'**
  String get reportPriorityDistribution;

  /// No description provided for @reportResolutionTime.
  ///
  /// In en, this message translates to:
  /// **'Resolution time'**
  String get reportResolutionTime;

  /// No description provided for @reportDepartmentPerformance.
  ///
  /// In en, this message translates to:
  /// **'Department performance'**
  String get reportDepartmentPerformance;

  /// No description provided for @reportTopTechnicians.
  ///
  /// In en, this message translates to:
  /// **'Top technicians'**
  String get reportTopTechnicians;

  /// No description provided for @reportTotalRequests.
  ///
  /// In en, this message translates to:
  /// **'Total requests'**
  String get reportTotalRequests;

  /// No description provided for @reportAllDepartments.
  ///
  /// In en, this message translates to:
  /// **'all departments'**
  String get reportAllDepartments;

  /// No description provided for @reportOfAllRequests.
  ///
  /// In en, this message translates to:
  /// **'of all requests'**
  String get reportOfAllRequests;

  /// No description provided for @reportSlaCompliance.
  ///
  /// In en, this message translates to:
  /// **'SLA compliance'**
  String get reportSlaCompliance;

  /// No description provided for @reportMaintenanceOnly.
  ///
  /// In en, this message translates to:
  /// **'maintenance only'**
  String get reportMaintenanceOnly;

  /// No description provided for @reportDoneWithNoSla.
  ///
  /// In en, this message translates to:
  /// **'{count} done with no SLA'**
  String reportDoneWithNoSla(String count);

  /// No description provided for @reportMinutes.
  ///
  /// In en, this message translates to:
  /// **'{count} minutes'**
  String reportMinutes(String count);

  /// No description provided for @reportAverageMinutes.
  ///
  /// In en, this message translates to:
  /// **'Avg {count} min'**
  String reportAverageMinutes(String count);

  /// No description provided for @reportNoResolutionTime.
  ///
  /// In en, this message translates to:
  /// **'No resolution data'**
  String get reportNoResolutionTime;

  /// No description provided for @reportDoneCount.
  ///
  /// In en, this message translates to:
  /// **'{count} done'**
  String reportDoneCount(String count);

  /// No description provided for @reportRequestsShort.
  ///
  /// In en, this message translates to:
  /// **'Req.'**
  String get reportRequestsShort;

  /// No description provided for @reportDoneShort.
  ///
  /// In en, this message translates to:
  /// **'Done'**
  String get reportDoneShort;

  /// No description provided for @reportPlanned.
  ///
  /// In en, this message translates to:
  /// **'PPM'**
  String get reportPlanned;

  /// No description provided for @reportCorrective.
  ///
  /// In en, this message translates to:
  /// **'CM'**
  String get reportCorrective;

  /// No description provided for @hoursShort.
  ///
  /// In en, this message translates to:
  /// **'{hours}h'**
  String hoursShort(String hours);

  /// No description provided for @daysShort.
  ///
  /// In en, this message translates to:
  /// **'{days}d'**
  String daysShort(String days);

  /// No description provided for @technicianAvailable.
  ///
  /// In en, this message translates to:
  /// **'Available'**
  String get technicianAvailable;

  /// No description provided for @technicianOffDuty.
  ///
  /// In en, this message translates to:
  /// **'Off duty'**
  String get technicianOffDuty;

  /// No description provided for @noAssetsInCategory.
  ///
  /// In en, this message translates to:
  /// **'No assets in this category'**
  String get noAssetsInCategory;

  /// No description provided for @selectSite.
  ///
  /// In en, this message translates to:
  /// **'Select Site'**
  String get selectSite;

  /// No description provided for @selectSiteMessage.
  ///
  /// In en, this message translates to:
  /// **'Please select a site'**
  String get selectSiteMessage;

  /// No description provided for @assignTechnician.
  ///
  /// In en, this message translates to:
  /// **'Assign technician'**
  String get assignTechnician;

  /// No description provided for @changeTechnician.
  ///
  /// In en, this message translates to:
  /// **'Change technician'**
  String get changeTechnician;

  /// No description provided for @assignAnotherTechnician.
  ///
  /// In en, this message translates to:
  /// **'Assign to another technician'**
  String get assignAnotherTechnician;

  /// No description provided for @sendBackSameTechnician.
  ///
  /// In en, this message translates to:
  /// **'Send back to the same technician'**
  String get sendBackSameTechnician;

  /// No description provided for @sendBack.
  ///
  /// In en, this message translates to:
  /// **'Send back'**
  String get sendBack;

  /// No description provided for @sendBackHint.
  ///
  /// In en, this message translates to:
  /// **'What is left to do'**
  String get sendBackHint;

  /// No description provided for @approveAndClose.
  ///
  /// In en, this message translates to:
  /// **'Approve and close'**
  String get approveAndClose;

  /// No description provided for @approveAndCloseQuestion.
  ///
  /// In en, this message translates to:
  /// **'The work is done as it should be? A closed request cannot be opened again.'**
  String get approveAndCloseQuestion;

  /// No description provided for @resumeWork.
  ///
  /// In en, this message translates to:
  /// **'Resume work'**
  String get resumeWork;

  /// No description provided for @workOnRequest.
  ///
  /// In en, this message translates to:
  /// **'Do the work'**
  String get workOnRequest;

  /// No description provided for @technicianAssigned.
  ///
  /// In en, this message translates to:
  /// **'The technician was assigned'**
  String get technicianAssigned;

  /// No description provided for @requestSentBack.
  ///
  /// In en, this message translates to:
  /// **'The request went back to the technician'**
  String get requestSentBack;

  /// No description provided for @requestClosed.
  ///
  /// In en, this message translates to:
  /// **'The request was closed'**
  String get requestClosed;

  /// No description provided for @workResumed.
  ///
  /// In en, this message translates to:
  /// **'The work was resumed'**
  String get workResumed;

  /// No description provided for @currentTechnician.
  ///
  /// In en, this message translates to:
  /// **'Has the work now'**
  String get currentTechnician;

  /// No description provided for @openRequests.
  ///
  /// In en, this message translates to:
  /// **'Open requests'**
  String get openRequests;

  /// No description provided for @noTechniciansForRequest.
  ///
  /// In en, this message translates to:
  /// **'No active technician in this department at this site'**
  String get noTechniciansForRequest;

  /// No description provided for @staysOnHoldNotice.
  ///
  /// In en, this message translates to:
  /// **'The work stays on hold with the new technician until it is resumed.'**
  String get staysOnHoldNotice;

  /// No description provided for @technicianUnavailableNotice.
  ///
  /// In en, this message translates to:
  /// **'The technician is no longer available. Assign another one.'**
  String get technicianUnavailableNotice;

  /// No description provided for @requestsCardHint.
  ///
  /// In en, this message translates to:
  /// **'Assign, follow up and close'**
  String get requestsCardHint;
}

class _AppLocalizationsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) => <String>['ar', 'en'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {


  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ar': return AppLocalizationsAr();
    case 'en': return AppLocalizationsEn();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.'
  );
}
