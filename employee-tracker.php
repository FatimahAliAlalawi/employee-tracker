<?php
/**
 * Plugin Name: Employee Work Tracker | متابعة
 * Plugin URI:  https://alrowad.edu.sa
 * Description: نظام متابعة إنجازات الموظفين وإدارة المشاكل والتقارير اليومية بدون الحاجة لتسجيل دخول الموظفين. ملف واحد شامل (Single-File Plugin).
 * Version:     2.7.2
 * Author:      Al-Rowad National Training Institute
 * Text Domain: employee-tracker
 * Requires PHP: 7.4
 * Requires at least: 5.8
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // منع الوصول المباشر للملف
}

/* =========================================================================
   الثوابت الأساسية
   ========================================================================= */
define( 'ET_VERSION', '1.0.0' );
define( 'ET_DB_VERSION', '2.5.0' );
define( 'ET_PLUGIN_FILE', __FILE__ );
define( 'ET_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ET_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ET_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/* =========================================================================
   1) ET_Database — إنشاء/ترقية الجداول (لا يحذف بيانات أبدًا عند التحديث)
   ========================================================================= */
class ET_Database {

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'et_' . $name;
	}

	public static function activate() {
		self::create_tables();
		self::seed_defaults();
		update_option( 'et_db_version', ET_DB_VERSION );
		update_option( 'et_activated_at', current_time( 'mysql' ) );

		if ( ! get_option( 'et_token_secret' ) ) {
			update_option( 'et_token_secret', wp_generate_password( 64, true, true ) );
		}

		if ( ! wp_next_scheduled( 'et_daily_reminder_cron' ) ) {
			wp_schedule_event( time(), 'et_quarter_hour', 'et_daily_reminder_cron' );
		}
	}

	public static function deactivate() {
		// عمدًا لا حذف لأي بيانات أو جداول أو إعدادات هنا
		wp_clear_scheduled_hook( 'et_daily_reminder_cron' );
	}

	public static function maybe_upgrade() {
		$installed = get_option( 'et_db_version', '' );
		if ( $installed !== ET_DB_VERSION ) {
			self::create_tables();
			update_option( 'et_db_version', ET_DB_VERSION );
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$departments = self::table( 'departments' );
		$employees   = self::table( 'employees' );
		$updates     = self::table( 'daily_updates' );
		$problems    = self::table( 'problems' );
		$logs        = self::table( 'problem_logs' );
		$weekly_tasks = self::table( 'weekly_tasks' );
		$task_comments = self::table( 'task_comments' );
		$task_updates = self::table( 'task_updates' );
		$task_members = self::table( 'task_members' );
		$projects = self::table( 'projects' );
		$checklist = self::table( 'task_checklist' );
		$task_attachments = self::table( 'task_attachments' );
		$help_requests = self::table( 'help_requests' );
		$notifications = self::table( 'notifications' );
		$audit_log = self::table( 'audit_log' );
		$update_comments = self::table( 'update_comments' );
		$leave_balances = self::table( 'leave_balances' );
		$leave_requests = self::table( 'leave_requests' );
		$sick_leave_requests = self::table( 'sick_leave_requests' );
		$permission_requests = self::table( 'permission_requests' );
		$attendance_records  = self::table( 'attendance_records' );
		$attendance_audit    = self::table( 'attendance_audit_logs' );

		$sql = "
		CREATE TABLE {$departments} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			manager_name VARCHAR(191) DEFAULT '' NOT NULL,
			status VARCHAR(20) DEFAULT 'active' NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$employees} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			department_id BIGINT UNSIGNED DEFAULT NULL,
			manager_name VARCHAR(191) DEFAULT '' NOT NULL,
			phone VARCHAR(50) DEFAULT '' NOT NULL,
			email VARCHAR(191) DEFAULT '' NOT NULL,
			shift VARCHAR(20) DEFAULT 'both' NOT NULL,
			access_code VARCHAR(20) DEFAULT '' NOT NULL,
			status VARCHAR(20) DEFAULT 'active' NOT NULL,
			att_morning_start_override VARCHAR(5) DEFAULT NULL,
			att_morning_end_override VARCHAR(5) DEFAULT NULL,
			att_evening_start_override VARCHAR(5) DEFAULT NULL,
			att_evening_end_override VARCHAR(5) DEFAULT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY department_id (department_id),
			KEY status (status),
			KEY name (name(80))
		) {$charset_collate};

		CREATE TABLE {$updates} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			employee_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED DEFAULT NULL,
			update_date DATE NOT NULL,
			achievements TEXT NULL,
			current_tasks TEXT NULL,
			has_problem TINYINT(1) NOT NULL DEFAULT 0,
			problem_description TEXT NULL,
			problem_priority VARCHAR(20) DEFAULT NULL,
			problem_impact VARCHAR(50) DEFAULT NULL,
			assistance_required TINYINT(1) NOT NULL DEFAULT 0,
			assistance_description TEXT NULL,
			tomorrow_plan TEXT NULL,
			attachments TEXT NULL,
			ai_summary TEXT NULL,
			source VARCHAR(20) NOT NULL DEFAULT 'manual',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY employee_id (employee_id),
			KEY update_date (update_date),
			KEY department_id (department_id)
		) {$charset_collate};

		CREATE TABLE {$problems} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			update_id BIGINT UNSIGNED DEFAULT NULL,
			employee_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED DEFAULT NULL,
			title VARCHAR(255) DEFAULT '' NOT NULL,
			description TEXT NULL,
			priority VARCHAR(20) DEFAULT 'medium' NOT NULL,
			impact VARCHAR(50) DEFAULT NULL,
			status VARCHAR(20) DEFAULT 'new' NOT NULL,
			assigned_to VARCHAR(191) DEFAULT '' NOT NULL,
			solution TEXT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			resolved_at DATETIME DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY employee_id (employee_id),
			KEY department_id (department_id),
			KEY status (status),
			KEY priority (priority)
		) {$charset_collate};

		CREATE TABLE {$logs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			problem_id BIGINT UNSIGNED NOT NULL,
			action VARCHAR(100) NOT NULL,
			old_value VARCHAR(255) DEFAULT '' NOT NULL,
			new_value VARCHAR(255) DEFAULT '' NOT NULL,
			notes TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY problem_id (problem_id)
		) {$charset_collate};

		CREATE TABLE {$weekly_tasks} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			employee_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED DEFAULT NULL,
			week_start_date DATE NOT NULL,
			task_day VARCHAR(20) DEFAULT NULL,
			title VARCHAR(255) NOT NULL,
			description TEXT NULL,
			priority VARCHAR(20) DEFAULT 'medium' NOT NULL,
			status VARCHAR(20) DEFAULT 'pending' NOT NULL,
			completed_at DATETIME DEFAULT NULL,
			progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY employee_id (employee_id),
			KEY week_start_date (week_start_date),
			KEY task_day (task_day),
			KEY priority (priority),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$task_comments} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			task_id BIGINT UNSIGNED NOT NULL,
			author VARCHAR(50) DEFAULT 'الإدارة' NOT NULL,
			message TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id)
		) {$charset_collate};

		CREATE TABLE {$task_updates} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			task_id BIGINT UNSIGNED NOT NULL,
			employee_id BIGINT UNSIGNED NOT NULL,
			progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
			achievements TEXT NULL,
			current_work TEXT NULL,
			has_problem TINYINT(1) NOT NULL DEFAULT 0,
			problem_description TEXT NULL,
			needs_help TINYINT(1) NOT NULL DEFAULT 0,
			help_description TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id),
			KEY employee_id (employee_id)
		) {$charset_collate};

		CREATE TABLE {$task_members} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			task_id BIGINT UNSIGNED NOT NULL,
			employee_id BIGINT UNSIGNED NOT NULL,
			role_label VARCHAR(100) DEFAULT '' NOT NULL,
			progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY task_employee (task_id, employee_id),
			KEY employee_id (employee_id)
		) {$charset_collate};

		CREATE TABLE {$projects} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			title VARCHAR(255) NOT NULL,
			description TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id)
		) {$charset_collate};

		CREATE TABLE {$checklist} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			task_id BIGINT UNSIGNED NOT NULL,
			text VARCHAR(255) NOT NULL,
			done TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id)
		) {$charset_collate};

		CREATE TABLE {$task_attachments} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			task_id BIGINT UNSIGNED NOT NULL,
			name VARCHAR(255) NOT NULL,
			url VARCHAR(500) NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id)
		) {$charset_collate};

		CREATE TABLE {$help_requests} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			task_id BIGINT UNSIGNED NOT NULL,
			from_employee_id BIGINT UNSIGNED NOT NULL,
			to_employee_id BIGINT UNSIGNED NOT NULL,
			help_type VARCHAR(100) DEFAULT '' NOT NULL,
			message TEXT NULL,
			attachment_url VARCHAR(500) DEFAULT NULL,
			attachment_name VARCHAR(255) DEFAULT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			created_at DATETIME NOT NULL,
			resolved_at DATETIME DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id),
			KEY to_employee_id (to_employee_id)
		) {$charset_collate};

		CREATE TABLE {$notifications} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			target_employee_id BIGINT UNSIGNED DEFAULT NULL,
			target_admin TINYINT(1) NOT NULL DEFAULT 0,
			message TEXT NOT NULL,
			is_read TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY target_employee_id (target_employee_id),
			KEY target_admin (target_admin)
		) {$charset_collate};

		CREATE TABLE {$audit_log} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			message TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id)
		) {$charset_collate};

		CREATE TABLE {$update_comments} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			update_id BIGINT UNSIGNED NOT NULL,
			author VARCHAR(50) DEFAULT 'الإدارة' NOT NULL,
			message TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY update_id (update_id)
		) {$charset_collate};

		CREATE TABLE {$leave_balances} (
			employee_id BIGINT UNSIGNED NOT NULL,
			accrual_start_date DATE NOT NULL,
			manual_adjustment_days DECIMAL(6,2) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (employee_id)
		) {$charset_collate};

		CREATE TABLE {$leave_requests} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			employee_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED DEFAULT NULL,
			start_date DATE NOT NULL,
			end_date DATE NOT NULL,
			days_count DECIMAL(6,2) NOT NULL DEFAULT 0,
			notes TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			balance_before DECIMAL(6,2) NOT NULL DEFAULT 0,
			admin_notes TEXT NULL,
			rejection_reason TEXT NULL,
			added_by_admin TINYINT(1) NOT NULL DEFAULT 0,
			decided_at DATETIME DEFAULT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY employee_id (employee_id),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$sick_leave_requests} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			employee_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED DEFAULT NULL,
			start_date DATE NOT NULL,
			end_date DATE NOT NULL,
			days_count DECIMAL(6,2) NOT NULL DEFAULT 0,
			notes TEXT NULL,
			attachment_url VARCHAR(500) DEFAULT NULL,
			attachment_name VARCHAR(255) DEFAULT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			admin_notes TEXT NULL,
			rejection_reason TEXT NULL,
			decided_at DATETIME DEFAULT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY employee_id (employee_id),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$permission_requests} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			employee_id BIGINT UNSIGNED NOT NULL,
			department_id BIGINT UNSIGNED DEFAULT NULL,
			perm_date DATE NOT NULL,
			time_out VARCHAR(10) NOT NULL DEFAULT '',
			time_return VARCHAR(10) NOT NULL DEFAULT '',
			reason VARCHAR(255) NOT NULL DEFAULT '',
			notes TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			admin_notes TEXT NULL,
			rejection_reason TEXT NULL,
			decided_at DATETIME DEFAULT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY employee_id (employee_id),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$attendance_records} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			employee_id BIGINT UNSIGNED NOT NULL,
			attendance_date DATE NOT NULL,
			check_in_time DATETIME DEFAULT NULL,
			check_out_time DATETIME DEFAULT NULL,
			check_in_lat DECIMAL(10,7) DEFAULT NULL,
			check_in_lng DECIMAL(10,7) DEFAULT NULL,
			check_in_accuracy DECIMAL(10,2) DEFAULT NULL,
			check_in_distance DECIMAL(10,2) DEFAULT NULL,
			check_in_ip VARCHAR(64) DEFAULT '' NOT NULL,
			check_out_lat DECIMAL(10,7) DEFAULT NULL,
			check_out_lng DECIMAL(10,7) DEFAULT NULL,
			check_out_accuracy DECIMAL(10,2) DEFAULT NULL,
			check_out_distance DECIMAL(10,2) DEFAULT NULL,
			check_out_ip VARCHAR(64) DEFAULT '' NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'present',
			late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
			worked_minutes INT UNSIGNED DEFAULT NULL,
			source VARCHAR(20) NOT NULL DEFAULT 'gps',
			is_manual TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY employee_date (employee_id, attendance_date),
			KEY attendance_date (attendance_date),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$attendance_audit} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			employee_id BIGINT UNSIGNED NOT NULL,
			attendance_date DATE NOT NULL,
			old_status VARCHAR(20) DEFAULT '' NOT NULL,
			new_status VARCHAR(20) DEFAULT '' NOT NULL,
			old_check_in DATETIME DEFAULT NULL,
			new_check_in DATETIME DEFAULT NULL,
			old_check_out DATETIME DEFAULT NULL,
			new_check_out DATETIME DEFAULT NULL,
			reason TEXT NOT NULL,
			notes TEXT NULL,
			admin_label VARCHAR(191) DEFAULT '' NOT NULL,
			admin_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY employee_id (employee_id),
			KEY attendance_date (attendance_date)
		) {$charset_collate};
		";

		dbDelta( $sql );

		// شبكة أمان: بعض السيرفرات تمنع dbDelta من تعديل جدول موجود مسبقًا (صلاحيات ALTER محدودة
		// أو ذاكرة تخزين مؤقت قديمة). نتحقق يدويًا من وجود عمود "shift" ونضيفه إن لم يكن موجودًا،
		// حتى لا تتعطل صفحات النظام (مثل لوحة المتابعة) بسبب عمود مفقود.
		$has_shift_col = $wpdb->get_var( "SHOW COLUMNS FROM {$employees} LIKE 'shift'" );
		if ( empty( $has_shift_col ) ) {
			$wpdb->query( "ALTER TABLE {$employees} ADD COLUMN shift VARCHAR(20) NOT NULL DEFAULT 'both' AFTER email" );
		}

		// نفس شبكة الأمان لجدول المهام الأسبوعية: نضيف عمودي "اليوم المستهدف" و"الأهمية"
		// يدويًا إن كانت المنصة مُثبَّتة مسبقًا قبل إضافة هذه الحقول.
		$has_task_day_col = $wpdb->get_var( "SHOW COLUMNS FROM {$weekly_tasks} LIKE 'task_day'" );
		if ( empty( $has_task_day_col ) ) {
			$wpdb->query( "ALTER TABLE {$weekly_tasks} ADD COLUMN task_day VARCHAR(20) DEFAULT NULL AFTER week_start_date" );
		}
		$has_task_priority_col = $wpdb->get_var( "SHOW COLUMNS FROM {$weekly_tasks} LIKE 'priority'" );
		if ( empty( $has_task_priority_col ) ) {
			$wpdb->query( "ALTER TABLE {$weekly_tasks} ADD COLUMN priority VARCHAR(20) NOT NULL DEFAULT 'medium' AFTER description" );
		}
		$has_progress_col = $wpdb->get_var( "SHOW COLUMNS FROM {$weekly_tasks} LIKE 'progress_percent'" );
		if ( empty( $has_progress_col ) ) {
			$wpdb->query( "ALTER TABLE {$weekly_tasks} ADD COLUMN progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER completed_at" );
		}
		$has_project_id_col = $wpdb->get_var( "SHOW COLUMNS FROM {$weekly_tasks} LIKE 'project_id'" );
		if ( empty( $has_project_id_col ) ) {
			$wpdb->query( "ALTER TABLE {$weekly_tasks} ADD COLUMN project_id BIGINT UNSIGNED DEFAULT NULL AFTER progress_percent" );
			$wpdb->query( "ALTER TABLE {$weekly_tasks} ADD COLUMN sequence_order INT UNSIGNED DEFAULT NULL AFTER project_id" );
			$wpdb->query( "ALTER TABLE {$weekly_tasks} ADD KEY project_id (project_id)" );
		}

		// شبكة أمان: عمود "حالة العمل الداخلية" على كل تحديث مهمة — منفصل عن حالة المهمة (pending/done)،
		// يوضح تحديدًا ماذا يفعل الموظف الآن (بدأ العمل / أنجز جزءًا / يحتاج مساعدة / بانتظار شخص...).
		$has_work_status_col = $wpdb->get_var( "SHOW COLUMNS FROM {$task_updates} LIKE 'work_status'" );
		if ( empty( $has_work_status_col ) ) {
			$wpdb->query( "ALTER TABLE {$task_updates} ADD COLUMN work_status VARCHAR(20) NOT NULL DEFAULT 'in_progress' AFTER progress_percent" );
		}

		// شبكة أمان: تاريخ استحقاق فعلي لكل مهمة (اختياري، منفصل عن "يوم الأسبوع") — يُستخدم لحساب شارات
		// التأخير تلقائيًا (متأخرة X يوم / مستحقة اليوم / خلال X يوم) بدل الاعتماد فقط على اليوم التقريبي.
		$has_due_date_col = $wpdb->get_var( "SHOW COLUMNS FROM {$weekly_tasks} LIKE 'due_date'" );
		if ( empty( $has_due_date_col ) ) {
			$wpdb->query( "ALTER TABLE {$weekly_tasks} ADD COLUMN due_date DATE DEFAULT NULL AFTER sequence_order" );
		}

		// شبكة أمان: تعبئة جدول أعضاء الفريق (task_members) لأي مهمة قديمة أُنشئت قبل ميزة "المهام الجماعية"،
		// بإضافة الموظف صاحب المهمة الأصلي كـ"المسؤول الرئيسي" — بدون هذا، سيختفي عن الموظف كل مهامه القديمة
		// فور تفعيل الترقية، لأن جلب المهام صار يعتمد على عضوية task_members بدل عمود employee_id مباشرة.
		$wpdb->query(
			"INSERT IGNORE INTO {$task_members} (task_id, employee_id, role_label, progress_percent, created_at)
			 SELECT t.id, t.employee_id, 'المسؤول الرئيسي', t.progress_percent, t.created_at
			 FROM {$weekly_tasks} t
			 LEFT JOIN {$task_members} m ON m.task_id = t.id AND m.employee_id = t.employee_id
			 WHERE m.id IS NULL"
		);

		// شبكة أمان: عمود "رمز الدخول الثابت" لكل موظف (لتفعيل تسجيل الدخول بالرمز على المنصات المُثبَّتة مسبقًا).
		$has_access_code_col = $wpdb->get_var( "SHOW COLUMNS FROM {$employees} LIKE 'access_code'" );
		if ( empty( $has_access_code_col ) ) {
			$wpdb->query( "ALTER TABLE {$employees} ADD COLUMN access_code VARCHAR(20) NOT NULL DEFAULT '' AFTER shift" );
		}
		// نولّد رمزًا لأي موظف قديم بلا رمز حتى لا يُحجب عن الدخول بعد تفعيل هذه الميزة.
		$missing_codes = $wpdb->get_col( "SELECT id FROM {$employees} WHERE access_code = '' OR access_code IS NULL" );
		foreach ( $missing_codes as $emp_id ) {
			$wpdb->update( $employees, array( 'access_code' => ET_Employees::generate_code() ), array( 'id' => (int) $emp_id ) );
		}

		// شبكة أمان: أوقات دوام مخصّصة اختيارية لكل موظف (بعض الموظفين يبدؤون فترتهم الصباحية
		// الساعة 8 وآخرون الساعة 9 مثلًا) — تُترك فارغة (NULL) لتُستخدم الإعدادات العامة كما هي؛
		// لا تُنشئ أي جدول جديد ولا تمسّ إعدادات الدوام العامة، فقط تسمح بتجاوزها لموظف بعينه.
		$has_att_override_col = $wpdb->get_var( "SHOW COLUMNS FROM {$employees} LIKE 'att_morning_start_override'" );
		if ( empty( $has_att_override_col ) ) {
			$wpdb->query( "ALTER TABLE {$employees} ADD COLUMN att_morning_start_override VARCHAR(5) DEFAULT NULL AFTER status" );
			$wpdb->query( "ALTER TABLE {$employees} ADD COLUMN att_morning_end_override VARCHAR(5) DEFAULT NULL AFTER att_morning_start_override" );
			$wpdb->query( "ALTER TABLE {$employees} ADD COLUMN att_evening_start_override VARCHAR(5) DEFAULT NULL AFTER att_morning_end_override" );
			$wpdb->query( "ALTER TABLE {$employees} ADD COLUMN att_evening_end_override VARCHAR(5) DEFAULT NULL AFTER att_evening_start_override" );
		}

		// شبكة أمان: عمودا مرفق اختياري (رابط + اسم) على طلب المساعدة/تحويل الدور — يسمحان للموظف برفع ملف
		// عمله الفعلي (تقرير، صورة، ...) ويصل مباشرة مع طلب المساعدة أو تحويل الدور للزميل المستهدف.
		$has_attachment_url_col = $wpdb->get_var( "SHOW COLUMNS FROM {$help_requests} LIKE 'attachment_url'" );
		if ( empty( $has_attachment_url_col ) ) {
			$wpdb->query( "ALTER TABLE {$help_requests} ADD COLUMN attachment_url VARCHAR(500) DEFAULT NULL AFTER message" );
			$wpdb->query( "ALTER TABLE {$help_requests} ADD COLUMN attachment_name VARCHAR(255) DEFAULT NULL AFTER attachment_url" );
		}

		// شبكة أمان: عمود "المصدر" على التحديثات اليومية — يميّز بين تحديث كتبه الموظف يدويًا ('manual')
		// وتحديث أُنشئ تلقائيًا لمجرد تعليمه مهمة "منجزة" ('task_auto')، حتى لا يُحسَب الثاني كتحديث يدوي
		// حقيقي عند فحص "هل عدّل تحديثه اليوم ضمن مهلة التعديل؟" (راجع ET_Updates::create/get_today_update).
		$has_source_col = $wpdb->get_var( "SHOW COLUMNS FROM {$updates} LIKE 'source'" );
		if ( empty( $has_source_col ) ) {
			$wpdb->query( "ALTER TABLE {$updates} ADD COLUMN source VARCHAR(20) NOT NULL DEFAULT 'manual' AFTER ai_summary" );
		}
	}

	private static function seed_defaults() {
		$defaults = ET_Settings::defaults();
		$current  = get_option( 'et_settings', array() );
		if ( empty( $current ) ) {
			update_option( 'et_settings', $defaults );
		}

		global $wpdb;
		$departments = self::table( 'departments' );
		$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$departments}" );
		if ( (int) $count === 0 ) {
			foreach ( array( 'الإدارة', 'تقنية المعلومات', 'التسويق', 'المبيعات', 'الموارد البشرية', 'المالية' ) as $name ) {
				$wpdb->insert( $departments, array(
					'name'       => $name,
					'status'     => 'active',
					'created_at' => current_time( 'mysql' ),
				) );
			}
		}
	}

	/** حذف كامل للبيانات — يُستدعى فقط إذا فعّلت الإدارة خيار "حذف البيانات عند إزالة البلجن" */
	public static function drop_all_tables() {
		global $wpdb;
		foreach ( array( 'attendance_audit_logs', 'attendance_records', 'permission_requests', 'sick_leave_requests', 'leave_requests', 'leave_balances', 'audit_log', 'notifications', 'help_requests', 'task_attachments', 'task_checklist', 'update_comments', 'task_members', 'task_updates', 'task_comments', 'projects', 'weekly_tasks', 'problem_logs', 'problems', 'daily_updates', 'employees', 'departments' ) as $t ) {
			$wpdb->query( "DROP TABLE IF EXISTS " . self::table( $t ) );
		}
		delete_option( 'et_settings' );
		delete_option( 'et_db_version' );
		delete_option( 'et_token_secret' );
		delete_option( 'et_activated_at' );
	}
}

/* =========================================================================
   2) ET_Security — Token آمن بدون WordPress Login + تنظيف المدخلات + Rate limit
   ========================================================================= */
class ET_Security {

	/** إصدار Token موقّع (HMAC) بدون حالة (Stateless) بعد اختيار الموظف اسمه */
	public static function issue_employee_token( $employee_id ) {
		$secret    = self::get_secret();
		$settings  = ET_Settings::get();
		$ttl_hours = isset( $settings['employee_session_hours'] ) ? (int) $settings['employee_session_hours'] : 12;
		$expires   = time() + ( $ttl_hours * HOUR_IN_SECONDS );

		$payload      = wp_json_encode( array( 'eid' => (int) $employee_id, 'exp' => $expires ) );
		$payload_b64  = self::b64url_encode( $payload );
		$sig          = hash_hmac( 'sha256', $payload_b64, $secret );

		return $payload_b64 . '.' . $sig;
	}

	/** التحقق من Token ويعيد employee_id عند النجاح أو WP_Error عند الفشل */
	public static function verify_employee_token( $token ) {
		if ( empty( $token ) || strpos( $token, '.' ) === false ) {
			return new WP_Error( 'et_invalid_token', __( 'جلسة غير صالحة، الرجاء اختيار اسمك مجددًا.', 'employee-tracker' ), array( 'status' => 401 ) );
		}

		list( $payload_b64, $sig ) = explode( '.', $token, 2 );
		$secret       = self::get_secret();
		$expected_sig = hash_hmac( 'sha256', $payload_b64, $secret );

		if ( ! hash_equals( $expected_sig, $sig ) ) {
			return new WP_Error( 'et_invalid_token', __( 'جلسة غير صالحة، الرجاء اختيار اسمك مجددًا.', 'employee-tracker' ), array( 'status' => 401 ) );
		}

		$payload = json_decode( self::b64url_decode( $payload_b64 ), true );
		if ( empty( $payload['eid'] ) || empty( $payload['exp'] ) ) {
			return new WP_Error( 'et_invalid_token', __( 'جلسة غير صالحة.', 'employee-tracker' ), array( 'status' => 401 ) );
		}
		if ( time() > (int) $payload['exp'] ) {
			return new WP_Error( 'et_token_expired', __( 'انتهت صلاحية الجلسة، الرجاء اختيار اسمك مجددًا.', 'employee-tracker' ), array( 'status' => 401 ) );
		}

		$employee = ET_Employees::get( (int) $payload['eid'] );
		if ( ! $employee || $employee->status !== 'active' ) {
			return new WP_Error( 'et_employee_inactive', __( 'الحساب غير متاح حاليًا.', 'employee-tracker' ), array( 'status' => 403 ) );
		}

		return (int) $payload['eid'];
	}

	private static function get_secret() {
		$secret = get_option( 'et_token_secret' );
		if ( ! $secret ) {
			$secret = wp_generate_password( 64, true, true );
			update_option( 'et_token_secret', $secret );
		}
		return $secret;
	}

	/**
	 * رمز سرّي مستقل (غير et_token_secret) يُستخدم فقط لحماية رابط تشغيل كرون التذكير
	 * الخارجي. لا يحتوي رموزًا خاصة حتى يبقى آمنًا للنسخ داخل رابط (URL) مباشرة.
	 */
	public static function get_cron_secret() {
		$secret = get_option( 'et_cron_secret' );
		if ( ! $secret ) {
			$secret = wp_generate_password( 40, false );
			update_option( 'et_cron_secret', $secret );
		}
		return $secret;
	}

	/** يولّد رمزًا سريًا جديدًا لرابط الكرون الخارجي (لو تسرّب الرابط القديم مثلاً) */
	public static function rotate_cron_secret() {
		$secret = wp_generate_password( 40, false );
		update_option( 'et_cron_secret', $secret );
		return $secret;
	}

	/**
	 * جلسة تبويب "الإدارة" بصفحة الموظفين: رمز مشترك واحد تحدده الإدارة من الإعدادات
	 * (وليس حساب مستخدم WordPress). التحقق من الرمز نفسه يتم في REST endpoint الخاص
	 * بتسجيل الدخول، وهذا التوكن فقط يثبت أن الجلسة اجتازت تلك الخطوة مسبقًا.
	 */
	public static function issue_admin_session_token() {
		$secret  = self::get_secret();
		$expires = time() + ( 12 * HOUR_IN_SECONDS );

		$payload     = wp_json_encode( array( 'adm' => 1, 'exp' => $expires ) );
		$payload_b64 = self::b64url_encode( $payload );
		$sig         = hash_hmac( 'sha256', $payload_b64, $secret );

		return $payload_b64 . '.' . $sig;
	}

	/** التحقق من توكن جلسة الإدارة، يعيد true عند النجاح أو WP_Error عند الفشل */
	public static function verify_admin_session_token( $token ) {
		if ( empty( $token ) || strpos( $token, '.' ) === false ) {
			return new WP_Error( 'et_invalid_admin_token', __( 'جلسة الإدارة غير صالحة، أدخل الرمز مجددًا.', 'employee-tracker' ), array( 'status' => 401 ) );
		}

		list( $payload_b64, $sig ) = explode( '.', $token, 2 );
		$secret       = self::get_secret();
		$expected_sig = hash_hmac( 'sha256', $payload_b64, $secret );

		if ( ! hash_equals( $expected_sig, $sig ) ) {
			return new WP_Error( 'et_invalid_admin_token', __( 'جلسة الإدارة غير صالحة، أدخل الرمز مجددًا.', 'employee-tracker' ), array( 'status' => 401 ) );
		}

		$payload = json_decode( self::b64url_decode( $payload_b64 ), true );
		if ( empty( $payload['adm'] ) || empty( $payload['exp'] ) ) {
			return new WP_Error( 'et_invalid_admin_token', __( 'جلسة الإدارة غير صالحة.', 'employee-tracker' ), array( 'status' => 401 ) );
		}
		if ( time() > (int) $payload['exp'] ) {
			return new WP_Error( 'et_admin_token_expired', __( 'انتهت صلاحية جلسة الإدارة، أدخل الرمز مجددًا.', 'employee-tracker' ), array( 'status' => 401 ) );
		}

		return true;
	}

	private static function b64url_encode( $data ) { return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); }
	private static function b64url_decode( $data ) { return base64_decode( strtr( $data, '-_', '+/' ) ); }

	public static function rate_limit_ok( $key, $max_attempts = 20, $window_seconds = 60 ) {
		$transient_key = 'et_rl_' . md5( $key );
		$count = (int) get_transient( $transient_key );
		if ( $count >= $max_attempts ) return false;
		set_transient( $transient_key, $count + 1, $window_seconds );
		return true;
	}

	public static function current_user_can_manage() {
		return current_user_can( 'manage_options' );
	}

	public static function sanitize_textarea( $value ) {
		return sanitize_textarea_field( wp_unslash( (string) $value ) );
	}

	public static function validate_upload( $file ) {
		$allowed_mimes = array(
			'jpg|jpeg' => 'image/jpeg',
			'png'      => 'image/png',
			'gif'      => 'image/gif',
			'webp'     => 'image/webp',
			'pdf'      => 'application/pdf',
			'doc'      => 'application/msword',
			'docx'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xls'      => 'application/vnd.ms-excel',
			'xlsx'     => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		);

		$filetype = wp_check_filetype( $file['name'], $allowed_mimes );
		if ( ! $filetype['ext'] || ! $filetype['type'] ) {
			return new WP_Error( 'et_invalid_file_type', __( 'نوع الملف غير مسموح به.', 'employee-tracker' ) );
		}

		$settings  = ET_Settings::get();
		$max_size  = isset( $settings['max_upload_size_mb'] ) ? (int) $settings['max_upload_size_mb'] : 10;
		$max_bytes = $max_size * MB_IN_BYTES;
		if ( $file['size'] > $max_bytes ) {
			/* translators: %d: أقصى حجم بالميغابايت */
			return new WP_Error( 'et_file_too_large', sprintf( __( 'حجم الملف يتجاوز الحد المسموح (%d ميجابايت).', 'employee-tracker' ), $max_size ) );
		}
		return true;
	}
}

/* =========================================================================
   3) ET_Settings — إعدادات البلجن
   ========================================================================= */
class ET_Settings {

	public static function defaults() {
		return array(
			'system_name'            => 'متابعة',
			'end_of_day_time'        => '15:00',
			'reminder_time'          => '13:30',
			'evening_reminder_time'  => '',
			'edit_window_minutes'    => 120,
			'allow_multiple_updates' => 0,
			'employee_session_hours' => 12,
			'show_gamification'      => 1,
			'max_upload_size_mb'     => 10,
			'delete_data_on_uninstall' => 0,
			'whatsapp_notify_enabled'   => 0,
			'whatsapp_admin_phone'      => '',
			'whatsapp_phone_number_id'  => '',
			'whatsapp_access_token'     => '',
			'whatsapp_template_name'    => '',
			'whatsapp_template_lang'    => '',
			'email_notify_enabled'    => 0,
			'email_notify_address'    => '',
			'email_notify_subject'    => 'إشعار تحديث موظف جديد',
			'employee_reminder_enabled' => 0,
			'employee_reminder_subject' => 'تذكير: لم يصلنا تحديثك اليومي',
			'task_reminder_enabled'  => 0,
			'task_reminder_time'     => '08:00',
			'task_reminder_subject'  => 'تذكير: لديك مهام لم تُنجز من يوم أمس',
			'admin_access_code'      => '',
			// نظام "الإجازات والاستئذانات": الرصيد السنوي الأساسي (معلوماتي/سقف مرجعي) والتراكم الشهري —
			// قابلان للتعديل من الإعدادات وليسا ثابتين (Hard-coded) داخل الواجهة أو منطق الحساب.
			'leave_annual_base_days'  => 21,
			'leave_monthly_accrual'   => 2.5,
			'leave_notify_email_enabled' => 1,
			// نظام "الحضور والانصراف": فترتا دوام منفصلتان (صباحية/مسائية) — كل القيم قابلة للتعديل من
			// الإعدادات، ولا شيء منها Hard-coded. حقل "الفترة" الموجود أصلاً بجدول الموظفين (shift:
			// morning/evening/both) هو ما يحدد أي فترة تُطبَّق على كل موظف (راجع ET_Attendance::schedule_for_employee).
			'attendance_morning_start'   => '08:00',
			'attendance_morning_end'     => '12:00',
			'attendance_evening_start'   => '16:00',
			'attendance_evening_end'     => '20:00',
			'attendance_grace_minutes'   => 0,
			'attendance_work_hours'      => 8,
			'attendance_location_lat'    => '',
			'attendance_location_lng'    => '',
			'attendance_location_radius' => 100,
			'attendance_working_days'    => 'sunday,monday,tuesday,wednesday,thursday',
		);
	}

	public static function get() {
		$saved = get_option( 'et_settings', array() );
		return wp_parse_args( $saved, self::defaults() );
	}

	public static function update( $new_values ) {
		$current = self::get();
		$merged  = wp_parse_args( $new_values, $current );
		update_option( 'et_settings', $merged );
		return $merged;
	}
}

/* =========================================================================
   3.5) ET_WhatsApp — إشعار فوري للإدارة عبر واتساب بزنس الرسمي (Meta Cloud API)
   ملاحظة مهمة: واتساب بزنس الرسمي من ميتا يرفض أي رسالة نصية عادية (type=text) تُرسل
   خارج "نافذة الرد" (24 ساعة من آخر رسالة أرسلها المستلم للرقم) — وبما أن هذا إشعار
   تلقائي متكرر يوميًا لا يعتمد على أن الإدارة تراسل الرقم أولاً، فالإرسال هنا يتم حصرًا
   عبر "قالب رسالة" (Message Template) معتمد مسبقًا من ميتا، لأن القوالب المعتمدة تصل
   في أي وقت بلا قيد الـ24 ساعة. القالب يجب أن يحتوي متغيرًا نصيًا واحدًا بجسم الرسالة
   (مثال نص القالب المطلوب اعتماده: "{{1}}")، يستقبل نص الإشعار الكامل جاهزًا — بنفس
   الطريقة التي كانت تُرسل بها الرسالة سابقًا عبر CallMeBot، بدون حاجة لإعادة اعتماد
   قالب جديد لكل نوع إشعار.
   ========================================================================= */
class ET_WhatsApp {

	/** إصدار Graph API المستخدم لإرسال الرسائل. إن أوقفت ميتا هذا الإصدار مستقبلاً
	 *  (تحدث كل سنتين تقريبًا)، يكفي تحديث هذا السطر وحده لإصدار أحدث. */
	const GRAPH_API_VERSION = 'v21.0';

	/**
	 * يرسل رسالة القالب المعتمد لرقم الإدارة عبر واتساب بزنس الرسمي من ميتا (Cloud API).
	 *
	 * @param string $message  نص الإشعار الكامل — يُمرَّر كمتغير القالب الوحيد {{1}}.
	 * @param bool   $blocking إذا true: الطلب حاجز (blocking) ويرجع الدالة مصفوفة تشخيصية
	 *                         تحتوي رد ميتا الفعلي. يُستخدم فقط من زر "رسالة تجريبية" في
	 *                         الإدارة حتى لا يبطّئ استجابة REST العادية للموظف.
	 * @return array|null مصفوفة تشخيص عند $blocking = true، وإلا null.
	 */
	public static function notify_admin( $message, $blocking = false ) {
		$settings = ET_Settings::get();

		if ( empty( $settings['whatsapp_notify_enabled'] ) ) {
			return $blocking ? array( 'ok' => false, 'error' => 'الإشعار غير مفعّل في الإعدادات.' ) : null;
		}

		$phone           = self::normalize_phone( $settings['whatsapp_admin_phone'] ?? '' );
		$phone_number_id = trim( $settings['whatsapp_phone_number_id'] ?? '' );
		$access_token    = trim( $settings['whatsapp_access_token'] ?? '' );
		$template_name   = trim( $settings['whatsapp_template_name'] ?? '' );
		$template_lang   = trim( $settings['whatsapp_template_lang'] ?? '' );

		if ( empty( $phone ) || empty( $phone_number_id ) || empty( $access_token ) || empty( $template_name ) || empty( $template_lang ) ) {
			return $blocking ? array( 'ok' => false, 'error' => 'يجب تعبئة كل حقول واتساب بزنس أولاً: رقم الإدارة، Phone Number ID، Access Token، اسم القالب، ولغة القالب.' ) : null;
		}

		$url = 'https://graph.facebook.com/' . self::GRAPH_API_VERSION . '/' . rawurlencode( $phone_number_id ) . '/messages';

		$payload = array(
			'messaging_product' => 'whatsapp',
			'to'                => $phone,
			'type'              => 'template',
			'template'          => array(
				'name'       => $template_name,
				'language'   => array( 'code' => $template_lang ),
				'components' => array(
					array(
						'type'       => 'body',
						'parameters' => array(
							array( 'type' => 'text', 'text' => $message ),
						),
					),
				),
			),
		);

		$response = wp_remote_post( $url, array(
			'timeout'   => $blocking ? 15 : 5,
			// إرسال غير حاجز حتى لا يبطّئ استجابة REST للموظف في حال تأخر رد ميتا
			'blocking'  => $blocking,
			'sslverify' => true,
			'headers'   => array(
				'Authorization' => 'Bearer ' . $access_token,
				'Content-Type'  => 'application/json',
			),
			'body' => wp_json_encode( $payload ),
		) );

		if ( ! $blocking ) return null;

		if ( is_wp_error( $response ) ) {
			$diag = array( 'ok' => false, 'error' => 'فشل الاتصال: ' . $response->get_error_message() );
			error_log( '[ET_WhatsApp] ' . $diag['error'] );
			return $diag;
		}

		$code     = wp_remote_retrieve_response_code( $response );
		$raw_body = wp_remote_retrieve_body( $response );
		$parsed   = json_decode( $raw_body, true );

		$diag = array(
			'ok'   => ( $code >= 200 && $code < 300 && ! empty( $parsed['messages'][0]['id'] ) ),
			'code' => $code,
			'body' => $raw_body,
			'url'  => $url,
		);

		if ( ! $diag['ok'] ) {
			$diag['error'] = ! empty( $parsed['error']['message'] )
				? $parsed['error']['message'] . ( ! empty( $parsed['error']['error_data']['details'] ) ? ' — ' . $parsed['error']['error_data']['details'] : '' )
				: 'رد غير متوقع من واتساب (HTTP ' . $code . ').';
		}

		error_log( '[ET_WhatsApp] HTTP ' . $code . ' — ' . $raw_body );

		return $diag;
	}

	/** يحوّل الرقم إلى الصيغة الدولية التي يتطلبها Graph API (أرقام فقط، بدون + أو أصفار بداية) */
	private static function normalize_phone( $phone ) {
		$phone = preg_replace( '/[^0-9+]/', '', (string) $phone );
		return ltrim( $phone, '+' );
	}
}

/* =========================================================================
   3.6) ET_EmailNotify — إشعار فوري للإدارة عبر البريد الإلكتروني (wp_mail)
   ========================================================================= */
class ET_EmailNotify {

	/**
	 * يرسل بريدًا إلى عنوان الإدارة المُعرَّف في الإعدادات عبر wp_mail.
	 *
	 * @param string      $message         نص الرسالة (سيُستخدم كجسم البريد).
	 * @param bool        $diagnostic      إذا true: يرجع مصفوفة تشخيصية (نجاح/فشل + سبب) بدل null.
	 *                                     يُستخدم فقط من زر "إرسال بريد تجريبي" في الإدارة.
	 * @param string|null $subject_override عنوان مخصّص للبريد يحل محل عنوان الإعدادات الثابت — يُستخدم
	 *                                     لجعل بريد "مهمة منجزة بانتظار الاعتماد" يحمل اسم المهمة نفسها
	 *                                     بعنوان البريد مباشرة، حتى يتميّز فورًا في صندوق وارد الإدارة عن
	 *                                     بريد "تحديث يومي" العادي (كلاهما كان يصل بنفس العنوان الثابت
	 *                                     تمامًا من قبل، فيصعب تمييز أيهما يحتاج اعتمادًا فعليًا بنظرة سريعة).
	 * @return array|null
	 */
	public static function notify_admin( $message, $diagnostic = false, $subject_override = null ) {
		$settings = ET_Settings::get();

		if ( empty( $settings['email_notify_enabled'] ) ) {
			return $diagnostic ? array( 'ok' => false, 'error' => 'إشعار البريد غير مفعّل في الإعدادات.' ) : null;
		}

		$to = trim( $settings['email_notify_address'] ?? '' );

		if ( empty( $to ) || ! is_email( $to ) ) {
			return $diagnostic ? array( 'ok' => false, 'error' => 'البريد الإلكتروني غير مُدخل أو غير صحيح.' ) : null;
		}

		if ( $subject_override !== null && trim( $subject_override ) !== '' ) {
			$subject = trim( $subject_override );
		} else {
			$subject = trim( $settings['email_notify_subject'] ?? '' );
			if ( empty( $subject ) ) $subject = 'إشعار تحديث موظف جديد';
		}

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		// نلتقط أخطاء wp_mail عبر hook مؤقت لأن wp_mail نفسها ترجع true/false فقط بدون تفاصيل السبب
		$last_error = null;
		$catch_error = function ( $wp_error ) use ( &$last_error ) {
			$last_error = $wp_error;
		};
		add_action( 'wp_mail_failed', $catch_error );

		$sent = wp_mail( $to, $subject, $message, $headers );

		remove_action( 'wp_mail_failed', $catch_error );

		if ( ! $diagnostic ) return null;

		if ( $sent ) {
			return array( 'ok' => true, 'to' => $to );
		}

		$reason = $last_error instanceof WP_Error
			? $last_error->get_error_message()
			: 'wp_mail أرجعت فشل بدون تفاصيل — تحقق من إعدادات SMTP في الموقع (بعض الاستضافات تمنع إرسال البريد الافتراضي في PHP وتحتاج بلجن SMTP).';

		error_log( '[ET_EmailNotify] فشل الإرسال إلى ' . $to . ': ' . $reason );

		return array( 'ok' => false, 'error' => $reason );
	}

	/**
	 * إرسال بريد عام لأي عنوان (يُستخدم لتذكير الموظفين، بعيدًا عن بريد الإدارة الثابت).
	 *
	 * @param bool $diagnostic إذا true: يرجع مصفوفة تشخيصية بدل true/false فقط.
	 * @return bool|array
	 */
	public static function send( $to, $subject, $message, $diagnostic = false ) {
		if ( empty( $to ) || ! is_email( $to ) ) {
			return $diagnostic ? array( 'ok' => false, 'error' => 'البريد الإلكتروني غير صحيح أو فارغ: "' . $to . '"' ) : false;
		}

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		$last_error = null;
		$catch_error = function ( $wp_error ) use ( &$last_error ) {
			$last_error = $wp_error;
		};
		add_action( 'wp_mail_failed', $catch_error );

		$sent = wp_mail( $to, $subject, $message, $headers );

		remove_action( 'wp_mail_failed', $catch_error );

		if ( ! $diagnostic ) return (bool) $sent;

		if ( $sent ) return array( 'ok' => true, 'to' => $to );

		$reason = $last_error instanceof WP_Error
			? $last_error->get_error_message()
			: 'wp_mail أرجعت فشل بدون تفاصيل — غالبًا مشكلة SMTP في السيرفر.';

		error_log( '[ET_EmailNotify] فشل تذكير الموظف على ' . $to . ': ' . $reason );

		return array( 'ok' => false, 'error' => $reason );
	}
}

/* =========================================================================
   4) ET_Departments
   ========================================================================= */
class ET_Departments {

	public static function all( $status = null ) {
		global $wpdb;
		$table = ET_Database::table( 'departments' );
		if ( $status ) {
			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY name ASC", $status ) );
		}
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY name ASC" );
	}

	public static function get( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'departments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function create( $data ) {
		global $wpdb;
		$table = ET_Database::table( 'departments' );
		$wpdb->insert( $table, array(
			'name'         => sanitize_text_field( $data['name'] ),
			'manager_name' => sanitize_text_field( $data['manager_name'] ?? '' ),
			'status'       => in_array( $data['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $data['status'] : 'active',
			'created_at'   => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id;
	}

	public static function update( $id, $data ) {
		global $wpdb;
		$table = ET_Database::table( 'departments' );
		return $wpdb->update( $table, array(
			'name'         => sanitize_text_field( $data['name'] ),
			'manager_name' => sanitize_text_field( $data['manager_name'] ?? '' ),
			'status'       => in_array( $data['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $data['status'] : 'active',
		), array( 'id' => (int) $id ) );
	}

	public static function delete_or_deactivate( $id ) {
		global $wpdb;
		$employees_table = ET_Database::table( 'employees' );
		$linked = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$employees_table} WHERE department_id = %d", $id ) );
		$table = ET_Database::table( 'departments' );
		if ( (int) $linked > 0 ) {
			return $wpdb->update( $table, array( 'status' => 'inactive' ), array( 'id' => (int) $id ) );
		}
		return $wpdb->delete( $table, array( 'id' => (int) $id ) );
	}

	public static function count_active() {
		global $wpdb;
		$table = ET_Database::table( 'departments' );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'active'" );
	}
}

/* =========================================================================
   5) ET_Employees — لا يُربط الموظف بأي WordPress User إطلاقًا
   ========================================================================= */
class ET_Employees {

	/** يتحقق أن القيمة وقت بصيغة HH:MM صالحة، وإلا يعيد null (يعني: استخدم الإعداد العام) */
	public static function sanitize_time_override( $value ) {
		$value = trim( (string) $value );
		if ( $value === '' ) return null;
		if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $value ) ) return null;
		return $value;
	}

	public static function get( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function active_for_picker() {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );
		return $wpdb->get_results(
			"SELECT e.id, e.name, d.name AS department_name
			 FROM {$table} e LEFT JOIN {$dept} d ON d.id = e.department_id
			 WHERE e.status = 'active' ORDER BY e.name ASC"
		);
	}

	public static function query( $args = array() ) {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );

		$args = wp_parse_args( $args, array(
			'search' => '', 'department_id' => 0, 'status' => '',
			'per_page' => 20, 'page' => 1, 'orderby' => 'name', 'order' => 'ASC',
		) );

		$where  = array( '1=1' );
		$params = array();

		if ( $args['search'] !== '' ) {
			$like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(e.name LIKE %s OR e.email LIKE %s OR e.phone LIKE %s)';
			array_push( $params, $like, $like, $like );
		}
		if ( ! empty( $args['department_id'] ) ) { $where[] = 'e.department_id = %d'; $params[] = (int) $args['department_id']; }
		if ( ! empty( $args['status'] ) )        { $where[] = 'e.status = %s'; $params[] = $args['status']; }

		$where_sql = implode( ' AND ', $where );
		$allowed_orderby = array( 'name', 'created_at', 'status' );
		$orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'name';
		$order   = strtoupper( $args['order'] ) === 'DESC' ? 'DESC' : 'ASC';

		$per_page = max( 1, (int) $args['per_page'] );
		$page     = max( 1, (int) $args['page'] );
		$offset   = ( $page - 1 ) * $per_page;

		$sql = "SELECT e.*, d.name AS department_name FROM {$table} e
				LEFT JOIN {$dept} d ON d.id = e.department_id
				WHERE {$where_sql} ORDER BY e.{$orderby} {$order} LIMIT %d OFFSET %d";
		$count_sql = "SELECT COUNT(*) FROM {$table} e WHERE {$where_sql}";

		$params_with_limit = array_merge( $params, array( $per_page, $offset ) );
		$items = $wpdb->get_results( $wpdb->prepare( $sql, $params_with_limit ) );
		$total = (int) ( empty( $params ) ? $wpdb->get_var( $count_sql ) : $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) );

		return array( 'items' => $items, 'total' => $total, 'pages' => (int) ceil( $total / $per_page ) );
	}

	/** ينظّف رمز الدخول (أرقام فقط، بحد أقصى 10 خانات) */
	public static function sanitize_code( $code ) {
		$code = preg_replace( '/[^0-9]/', '', (string) $code );
		return substr( $code, 0, 10 );
	}

	/** هل رمز الدخول هذا مستخدم لموظف آخر غير $exclude_id؟ */
	public static function code_taken( $code, $exclude_id = 0 ) {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		$code  = self::sanitize_code( $code );
		if ( $code === '' ) return false;
		$sql = "SELECT COUNT(*) FROM {$table} WHERE access_code = %s";
		$params = array( $code );
		if ( $exclude_id > 0 ) { $sql .= ' AND id != %d'; $params[] = (int) $exclude_id; }
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) ) > 0;
	}

	/** يولّد رمز دخول ثابت (4 أرقام) غير مكرر بين الموظفين — يُستخدم فقط كشبكة أمان (ترقية قديمة)، لا يُستخدم من نموذج الإدارة */
	public static function generate_code() {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		$attempts = 0;
		do {
			$code = (string) wp_rand( 1000, 9999 );
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE access_code = %s", $code ) );
			$attempts++;
		} while ( (int) $exists > 0 && $attempts < 20 );
		return $code;
	}

	public static function create( $data ) {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		$code  = self::sanitize_code( $data['access_code'] ?? '' );
		if ( $code === '' ) { $code = self::generate_code(); }
		$wpdb->insert( $table, array(
			'name'          => sanitize_text_field( $data['name'] ),
			'department_id' => ! empty( $data['department_id'] ) ? (int) $data['department_id'] : null,
			'manager_name'  => sanitize_text_field( $data['manager_name'] ?? '' ),
			'phone'         => sanitize_text_field( $data['phone'] ?? '' ),
			'email'         => sanitize_email( $data['email'] ?? '' ),
			'shift'         => in_array( $data['shift'] ?? 'both', array( 'morning', 'evening', 'both' ), true ) ? $data['shift'] : 'both',
			'access_code'   => $code,
			'status'        => in_array( $data['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $data['status'] : 'active',
			'att_morning_start_override' => self::sanitize_time_override( $data['att_morning_start_override'] ?? '' ),
			'att_morning_end_override'   => self::sanitize_time_override( $data['att_morning_end_override'] ?? '' ),
			'att_evening_start_override' => self::sanitize_time_override( $data['att_evening_start_override'] ?? '' ),
			'att_evening_end_override'   => self::sanitize_time_override( $data['att_evening_end_override'] ?? '' ),
			'created_at'    => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id;
	}

	public static function update( $id, $data ) {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		$code  = self::sanitize_code( $data['access_code'] ?? '' );
		if ( $code === '' ) {
			// لا نفرغ رمز موظف قائم بالخطأ — إذا تُرك الحقل فارغًا نُبقي رمزه الحالي (أو نولّد له واحدًا إن لم يوجد).
			$existing = self::get( $id );
			$code = ( $existing && $existing->access_code ) ? $existing->access_code : self::generate_code();
		}
		return $wpdb->update( $table, array(
			'name'          => sanitize_text_field( $data['name'] ),
			'department_id' => ! empty( $data['department_id'] ) ? (int) $data['department_id'] : null,
			'manager_name'  => sanitize_text_field( $data['manager_name'] ?? '' ),
			'phone'         => sanitize_text_field( $data['phone'] ?? '' ),
			'email'         => sanitize_email( $data['email'] ?? '' ),
			'shift'         => in_array( $data['shift'] ?? 'both', array( 'morning', 'evening', 'both' ), true ) ? $data['shift'] : 'both',
			'access_code'   => $code,
			'status'        => in_array( $data['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $data['status'] : 'active',
			'att_morning_start_override' => self::sanitize_time_override( $data['att_morning_start_override'] ?? '' ),
			'att_morning_end_override'   => self::sanitize_time_override( $data['att_morning_end_override'] ?? '' ),
			'att_evening_start_override' => self::sanitize_time_override( $data['att_evening_start_override'] ?? '' ),
			'att_evening_end_override'   => self::sanitize_time_override( $data['att_evening_end_override'] ?? '' ),
		), array( 'id' => (int) $id ) );
	}

	public static function deactivate( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		return $wpdb->update( $table, array( 'status' => 'inactive' ), array( 'id' => (int) $id ) );
	}

	public static function count_active() {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'active'" );
	}

	/** كل الموظفين (لأي حالة) — تُستخدم في قوائم فلترة التقارير */
	public static function all() {
		global $wpdb;
		$table = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );
		return $wpdb->get_results(
			"SELECT e.*, d.name AS department_name FROM {$table} e
			 LEFT JOIN {$dept} d ON d.id = e.department_id
			 ORDER BY e.name ASC"
		);
	}
}

/* =========================================================================
   6) ET_Updates
   ========================================================================= */
class ET_Updates {

	/** @param string|null $source مرّر 'manual' لتجاهل أي تحديث أُنشئ تلقائيًا بمجرد تعليم مهمة "منجزة"
	 *  (source='task_auto') عند فحص "هل أرسل الموظف تحديثه اليدوي اليوم؟" — حتى لا يُحسَب إنجاز مهمة وحده
	 *  كأنه التحديث اليدوي الكامل نفسه (يمنع الموظف من التعديل عليه، أو يُظهر له شارة "تم الإرسال" زورًا). */
	public static function get_today_update( $employee_id, $date = null, $source = null ) {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$date  = $date ?: current_time( 'Y-m-d' );
		if ( $source ) {
			return $wpdb->get_row( $wpdb->prepare(
				"SELECT * FROM {$table} WHERE employee_id = %d AND update_date = %s AND source = %s ORDER BY id DESC LIMIT 1",
				$employee_id, $date, $source
			) );
		}
		return $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE employee_id = %d AND update_date = %s ORDER BY id DESC LIMIT 1",
			$employee_id, $date
		) );
	}

	public static function get( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function create( $employee_id, $data ) {
		global $wpdb;
		$settings = ET_Settings::get();
		$today    = current_time( 'Y-m-d' );

		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee ) {
			return new WP_Error( 'et_employee_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$has_problem = ! empty( $data['has_problem'] ) ? 1 : 0;
		$table       = ET_Database::table( 'daily_updates' );
		$raw_source  = $data['source'] ?? 'manual';
		$source      = in_array( $raw_source, array( 'manual', 'task_auto' ), true ) ? $raw_source : 'manual';

		$fields = array(
			'achievements'            => ET_Security::sanitize_textarea( $data['achievements'] ?? '' ),
			'current_tasks'           => ET_Security::sanitize_textarea( $data['current_tasks'] ?? '' ),
			'has_problem'             => $has_problem,
			'problem_description'     => $has_problem ? ET_Security::sanitize_textarea( $data['problem_description'] ?? '' ) : '',
			'problem_priority'        => $has_problem ? sanitize_text_field( $data['problem_priority'] ?? 'medium' ) : null,
			'problem_impact'          => $has_problem ? sanitize_text_field( $data['problem_impact'] ?? '' ) : null,
			'assistance_required'     => ! empty( $data['assistance_required'] ) ? 1 : 0,
			'assistance_description'  => ET_Security::sanitize_textarea( $data['assistance_description'] ?? '' ),
			'tomorrow_plan'           => ET_Security::sanitize_textarea( $data['tomorrow_plan'] ?? '' ),
			'source'                  => $source,
			'updated_at'              => current_time( 'mysql' ),
		);
		if ( ! empty( $data['attachments'] ) ) {
			$fields['attachments'] = wp_json_encode( $data['attachments'] );
		}

		// تحديث تلقائي (source='task_auto'): يُنشأ فقط لمجرد تعليم موظف مهمة "منجزة" (بدل كتابة تحديث
		// يدوي) — كل مهمة تُعلَّم منجزة تُنشئ سجلها المستقل الخاص بها دومًا (لا يُدمَج مع غيره ولا يخضع
		// لمنطق "نافذة التعديل"/"تحديث واحد باليوم" الخاص بالتحديث اليدوي)، لكنه لا يزال يُحتسب كـ"تحديث
		// لهذا اليوم" لأغراض قائمة "لم يرسلوا تحديثهم" وتقرير التحديثات وسلسلة الالتزام (كلها تُحصي بحسب
		// update_date فقط بلا تمييز للمصدر) — بالضبط كما طلب المستخدم: "يصير عنده خيارين، يدوي أو تعليم
		// المهمة فقط، وكلاهما يُحسب كتحديث فعلي لليوم".
		if ( $source === 'task_auto' ) {
			$fields['employee_id']   = $employee_id;
			$fields['department_id'] = $employee->department_id;
			$fields['update_date']   = $today;
			$fields['created_at']    = current_time( 'mysql' );
			if ( ! isset( $fields['attachments'] ) ) $fields['attachments'] = '';
			$wpdb->insert( $table, $fields );
			return $wpdb->insert_id;
		}

		// من هنا فصاعدًا: مسار التحديث اليدوي الأصلي بلا أي تغيير — نتجاهل أي تحديثات تلقائية سابقة
		// اليوم عند فحص "هل أرسل تحديثه اليوم؟" (source='manual' فقط) حتى لا يمنع تعليم مهمة "منجزة"
		// الموظف من إرسال تحديثه اليدوي الحقيقي لاحقًا بنفس اليوم، ولا يُظهر له خطأ "انتهت مهلة التعديل"
		// بسبب تحديث تلقائي هو لم يكتبه أصلاً.
		$existing = self::get_today_update( $employee_id, $today, 'manual' );

		// حالة وجود تحديث سابق اليوم: إما نافذة تعديل مسموحة أو منع تام
		if ( $existing && empty( $settings['allow_multiple_updates'] ) ) {
			if ( ! self::can_edit( $existing ) ) {
				return new WP_Error( 'et_already_submitted', __( 'لقد قمت بإرسال تحديثك اليوم بالفعل، وانتهت مهلة التعديل المسموحة.', 'employee-tracker' ), array( 'status' => 409, 'update_id' => $existing->id ) );
			}
			// داخل نافذة التعديل: تحديث نفس السجل بدل إنشاء سجل جديد
			$wpdb->update( $table, $fields, array( 'id' => $existing->id ) );
			$update_id = $existing->id;

			if ( $has_problem ) {
				ET_Problems::create_from_update( $update_id, $employee, $data );
			}
			return $update_id;
		}

		// تحديث جديد (اليوم الأول أو النظام يسمح بأكثر من تحديث يوميًا)
		$fields['employee_id']   = $employee_id;
		$fields['department_id'] = $employee->department_id;
		$fields['update_date']   = $today;
		$fields['created_at']    = current_time( 'mysql' );
		if ( ! isset( $fields['attachments'] ) ) $fields['attachments'] = '';

		$wpdb->insert( $table, $fields );
		$update_id = $wpdb->insert_id;

		if ( $has_problem ) {
			ET_Problems::create_from_update( $update_id, $employee, $data );
		}

		return $update_id;
	}

	/** يبني نص إشعار "تحديث يومي" (نفس الصيغة المستخدمة بالضبط لتحديث يدوي حقيقي) — يُستخدم من مسارين معًا:
	 *  إرسال تحديث يدوي فعلي (submit_update)، وتعليم مهمة "منجزة" مباشرة بدل كتابة تحديث (notify_member_completed)
	 *  حتى يصل البريد للإدارة بنفس الشكل تمامًا في الحالتين، فتماشيًا مع طلب المستخدم: "يرسله للإدارة إيميل
	 *  كأنه سجّل تحديثه اليومي اليدوي" بغض النظر عن أي الطريقتين استخدمها الموظف فعليًا.
	 *
	 * @param object $employee    صف الموظف (يحتاج ->name).
	 * @param string $dept_name   اسم القسم الجاهز للعرض (أو '—').
	 * @param array  $data        نفس شكل $data المُمرَّر لـ create() (achievements/current_tasks/has_problem/...).
	 * @param bool   $full        true لنسخة كاملة (بريد)، false لنسخة مختصرة (واتساب).
	 */
	public static function build_summary_message( $employee, $dept_name, $data, $full = true ) {
		$has_problem = ! empty( $data['has_problem'] );
		$needs_help  = ! empty( $data['assistance_required'] );

		$clip = function ( $text, $limit = 200 ) {
			$text = trim( (string) $text );
			if ( $text === '' ) return '—';
			if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $limit ) {
				return mb_substr( $text, 0, $limit ) . '…';
			}
			return $text;
		};

		$m  = ( ( $data['source'] ?? '' ) === 'task_auto' ) ? "✅ مهمة منجزة — بانتظار اعتماد الإدارة\n" : "✅ تحديث يومي جديد\n";
		$m .= 'الموظف: ' . $employee->name . "\n";
		$m .= 'القسم: ' . $dept_name . "\n";
		$m .= 'الوقت: ' . current_time( 'Y-m-d H:i' ) . "\n";
		$m .= "\n";

		$m .= "📌 الإنجازات:\n" . ( $full ? ( trim( (string) ( $data['achievements'] ?? '' ) ) !== '' ? trim( $data['achievements'] ) : '—' ) : $clip( $data['achievements'] ?? '' ) ) . "\n\n";
		$m .= "🗂️ المهام الحالية:\n" . ( $full ? ( trim( (string) ( $data['current_tasks'] ?? '' ) ) !== '' ? trim( $data['current_tasks'] ) : '—' ) : $clip( $data['current_tasks'] ?? '' ) ) . "\n";

		if ( $has_problem ) {
			$m .= "\n⚠️ مشكلة مسجّلة:\n";
			$m .= ( $full ? ( trim( (string) ( $data['problem_description'] ?? '' ) ) !== '' ? trim( $data['problem_description'] ) : '—' ) : $clip( $data['problem_description'] ?? '', 150 ) ) . "\n";
			if ( ! empty( $data['problem_priority'] ) ) $m .= 'الأولوية: ' . $data['problem_priority'] . "\n";
			if ( ! empty( $data['problem_impact'] ) )   $m .= 'الأثر: ' . $data['problem_impact'] . "\n";
		}

		if ( $needs_help ) {
			$m .= "\n🆘 يحتاج مساعدة:\n" . ( $full ? ( trim( (string) ( $data['assistance_description'] ?? '' ) ) !== '' ? trim( $data['assistance_description'] ) : '—' ) : $clip( $data['assistance_description'] ?? '', 150 ) ) . "\n";
		}

		if ( ! empty( $data['tomorrow_plan'] ) ) {
			$m .= "\n📅 خطة الغد:\n" . ( $full ? trim( $data['tomorrow_plan'] ) : $clip( $data['tomorrow_plan'] ) ) . "\n";
		}

		if ( ! empty( $data['attachments'] ) && is_array( $data['attachments'] ) ) {
			$m .= "\n📎 المرفقات (" . count( $data['attachments'] ) . "):\n";
			foreach ( $data['attachments'] as $att ) {
				$name = ! empty( $att['name'] ) ? $att['name'] : 'ملف';
				$url  = ! empty( $att['url'] ) ? $att['url'] : '';
				$m .= '- ' . $name . ( $url ? ( ' : ' . $url ) : '' ) . "\n";
			}
		}

		return trim( $m );
	}

	public static function can_edit( $update_row ) {
		$settings = ET_Settings::get();
		$window   = (int) $settings['edit_window_minutes'];
		if ( $window <= 0 ) return false;
		return ( time() - strtotime( $update_row->created_at ) ) <= ( $window * MINUTE_IN_SECONDS );
	}

	public static function query( $args = array() ) {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$emp   = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );

		$args = wp_parse_args( $args, array(
			'search' => '', 'employee_id' => 0, 'department_id' => 0, 'has_problem' => '',
			'date_from' => '', 'date_to' => '', 'per_page' => 20, 'page' => 1,
		) );

		$where  = array( '1=1' );
		$params = array();

		if ( $args['search'] !== '' ) {
			$like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(u.achievements LIKE %s OR u.current_tasks LIKE %s OR u.problem_description LIKE %s OR e.name LIKE %s)';
			array_push( $params, $like, $like, $like, $like );
		}
		if ( ! empty( $args['employee_id'] ) )   { $where[] = 'u.employee_id = %d'; $params[] = (int) $args['employee_id']; }
		if ( ! empty( $args['department_id'] ) ) { $where[] = 'u.department_id = %d'; $params[] = (int) $args['department_id']; }
		if ( $args['has_problem'] !== '' )       { $where[] = 'u.has_problem = %d'; $params[] = (int) $args['has_problem']; }
		if ( ! empty( $args['date_from'] ) )     { $where[] = 'u.update_date >= %s'; $params[] = $args['date_from']; }
		if ( ! empty( $args['date_to'] ) )       { $where[] = 'u.update_date <= %s'; $params[] = $args['date_to']; }

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, (int) $args['per_page'] );
		$page      = max( 1, (int) $args['page'] );
		$offset    = ( $page - 1 ) * $per_page;

		$sql = "SELECT u.*, e.name AS employee_name, d.name AS department_name
				FROM {$table} u
				LEFT JOIN {$emp} e ON e.id = u.employee_id
				LEFT JOIN {$dept} d ON d.id = u.department_id
				WHERE {$where_sql} ORDER BY u.created_at DESC LIMIT %d OFFSET %d";
		$count_sql = "SELECT COUNT(*) FROM {$table} u LEFT JOIN {$emp} e ON e.id = u.employee_id WHERE {$where_sql}";

		$params_with_limit = array_merge( $params, array( $per_page, $offset ) );
		$items = $wpdb->get_results( $wpdb->prepare( $sql, $params_with_limit ) );
		$total = (int) ( empty( $params ) ? $wpdb->get_var( $count_sql ) : $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) );

		return array( 'items' => $items, 'total' => $total, 'pages' => (int) ceil( $total / $per_page ) );
	}

	/** كل التحديثات المطابقة للفلاتر بدون Pagination — تُستخدم للتصدير */
	public static function query_all( $args = array() ) {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$emp   = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );

		$args = wp_parse_args( $args, array(
			'employee_id' => 0, 'department_id' => 0, 'date_from' => '', 'date_to' => '',
		) );

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['employee_id'] ) )   { $where[] = 'u.employee_id = %d'; $params[] = (int) $args['employee_id']; }
		if ( ! empty( $args['department_id'] ) ) { $where[] = 'u.department_id = %d'; $params[] = (int) $args['department_id']; }
		if ( ! empty( $args['date_from'] ) )     { $where[] = 'u.update_date >= %s'; $params[] = $args['date_from']; }
		if ( ! empty( $args['date_to'] ) )       { $where[] = 'u.update_date <= %s'; $params[] = $args['date_to']; }

		$where_sql = implode( ' AND ', $where );

		$sql = "SELECT u.*, e.name AS employee_name, d.name AS department_name
				FROM {$table} u
				LEFT JOIN {$emp} e ON e.id = u.employee_id
				LEFT JOIN {$dept} d ON d.id = u.department_id
				WHERE {$where_sql} ORDER BY u.update_date DESC, u.created_at DESC";

		if ( empty( $params ) ) return $wpdb->get_results( $sql );
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	public static function count_updates_today() {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$today = current_time( 'Y-m-d' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE update_date = %s", $today ) );
	}

	/** عدد الموظفين (الأشخاص) الذين أرسلوا تحديثهم اليوم — تُستخدم بلوحة المتابعة لحساب نسبة الالتزام */
	public static function count_today() {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$today = current_time( 'Y-m-d' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT employee_id) FROM {$table} WHERE update_date = %s", $today ) );
	}

	/**
	 * يرجع الموظفين النشطين الذين لم يرسلوا تحديث اليوم بعد.
	 *
	 * @param string|null $shift فلترة اختيارية حسب الفترة: 'morning' أو 'evening'.
	 *                           موظف بفترة 'both' يظهر دائمًا بغض النظر عن الفلتر.
	 *                           تمرير null يرجع الجميع بدون فلترة فترة.
	 */
	public static function not_submitted_today( $shift = null ) {
		global $wpdb;
		$emp   = ET_Database::table( 'employees' );
		$table = ET_Database::table( 'daily_updates' );
		$dept  = ET_Database::table( 'departments' );
		$today = current_time( 'Y-m-d' );

		$shift_sql = '';
		$params    = array( $today );
		if ( in_array( $shift, array( 'morning', 'evening' ), true ) ) {
			$shift_sql = ' AND e.shift IN (%s, %s) ';
			$params[]  = $shift;
			$params[]  = 'both';
		}

		$results = $wpdb->get_results( $wpdb->prepare(
			"SELECT e.id, e.name, e.email, e.shift, d.name AS department_name,
				(SELECT MAX(update_date) FROM {$table} u2 WHERE u2.employee_id = e.id) AS last_update_date
			 FROM {$emp} e LEFT JOIN {$dept} d ON d.id = e.department_id
			 WHERE e.status = 'active' AND e.id NOT IN (SELECT employee_id FROM {$table} WHERE update_date = %s)
			 {$shift_sql}
			 ORDER BY e.name ASC",
			$params
		) );

		// حماية: لو فشل الاستعلام لأي سبب (مثل عمود مفقود)، نرجع مصفوفة فارغة بدل null
		// حتى لا تتعطل الصفحات التي تستخدم count()/foreach() على النتيجة مباشرة.
		return is_array( $results ) ? $results : array();
	}

	public static function committed_days_this_month( $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$month_start = current_time( 'Y-m-01' );
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(DISTINCT update_date) FROM {$table} WHERE employee_id = %d AND update_date >= %s",
			$employee_id, $month_start
		) );
	}

	public static function achievements_count_this_month( $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$month_start = current_time( 'Y-m-01' );
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$table} WHERE employee_id = %d AND update_date >= %s AND achievements != ''",
			$employee_id, $month_start
		) );
	}

	public static function current_streak( $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'daily_updates' );
		$dates = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT update_date FROM {$table} WHERE employee_id = %d ORDER BY update_date DESC LIMIT 90",
			$employee_id
		) );
		if ( empty( $dates ) ) return 0;

		$streak = 0;
		$cursor = current_time( 'Y-m-d' );
		foreach ( $dates as $date ) {
			if ( $date === $cursor ) {
				$streak++;
				$cursor = date( 'Y-m-d', strtotime( $cursor . ' -1 day' ) );
			} else {
				break;
			}
		}
		return $streak;
	}
}

/* =========================================================================
   7) ET_Problems — مع سجل تغييرات كامل (Problem History)
   ========================================================================= */
class ET_Problems {

	const STATUSES   = array( 'new', 'in_progress', 'waiting_action', 'resolved', 'closed' );
	const PRIORITIES = array( 'low', 'medium', 'high', 'critical' );

	public static function status_label( $status ) {
		$map = array( 'new' => 'جديدة', 'in_progress' => 'قيد المتابعة', 'waiting_action' => 'بانتظار إجراء', 'resolved' => 'تم الحل', 'closed' => 'مغلقة' );
		return $map[ $status ] ?? $status;
	}

	public static function priority_label( $priority ) {
		$map = array( 'low' => 'منخفض', 'medium' => 'متوسط', 'high' => 'عالي', 'critical' => 'حرج' );
		return $map[ $priority ] ?? $priority;
	}

	public static function create_from_update( $update_id, $employee, $data ) {
		global $wpdb;
		$table = ET_Database::table( 'problems' );

		$description = ET_Security::sanitize_textarea( $data['problem_description'] ?? '' );
		$title = mb_substr( trim( $description ), 0, 80 );
		if ( $title === '' ) $title = 'مشكلة بدون عنوان';

		$wpdb->insert( $table, array(
			'update_id'     => $update_id,
			'employee_id'   => $employee->id,
			'department_id' => $employee->department_id,
			'title'         => $title,
			'description'   => $description,
			'priority'      => in_array( $data['problem_priority'] ?? 'medium', self::PRIORITIES, true ) ? $data['problem_priority'] : 'medium',
			'impact'        => sanitize_text_field( $data['problem_impact'] ?? '' ),
			'status'        => 'new',
			'created_at'    => current_time( 'mysql' ),
			'updated_at'    => current_time( 'mysql' ),
		) );

		$problem_id = $wpdb->insert_id;
		self::log( $problem_id, 'created', '', '', sprintf( 'أنشأ %s المشكلة تلقائيًا من التحديث اليومي.', $employee->name ) );
		return $problem_id;
	}

	public static function get( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'problems' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function query( $args = array() ) {
		global $wpdb;
		$table = ET_Database::table( 'problems' );
		$emp   = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );

		$args = wp_parse_args( $args, array(
			'search' => '', 'employee_id' => 0, 'department_id' => 0, 'priority' => '', 'status' => '',
			'date_from' => '', 'date_to' => '', 'per_page' => 20, 'page' => 1,
		) );

		$where  = array( '1=1' );
		$params = array();

		if ( $args['search'] !== '' ) {
			$like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(p.title LIKE %s OR p.description LIKE %s OR e.name LIKE %s)';
			array_push( $params, $like, $like, $like );
		}
		foreach ( array( 'employee_id' => 'p.employee_id', 'department_id' => 'p.department_id' ) as $key => $col ) {
			if ( ! empty( $args[ $key ] ) ) { $where[] = "{$col} = %d"; $params[] = (int) $args[ $key ]; }
		}
		if ( ! empty( $args['priority'] ) ) { $where[] = 'p.priority = %s'; $params[] = $args['priority']; }
		if ( ! empty( $args['status'] ) )   { $where[] = 'p.status = %s'; $params[] = $args['status']; }
		if ( ! empty( $args['date_from'] ) ) { $where[] = 'DATE(p.created_at) >= %s'; $params[] = $args['date_from']; }
		if ( ! empty( $args['date_to'] ) )   { $where[] = 'DATE(p.created_at) <= %s'; $params[] = $args['date_to']; }

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, (int) $args['per_page'] );
		$page      = max( 1, (int) $args['page'] );
		$offset    = ( $page - 1 ) * $per_page;

		$sql = "SELECT p.*, e.name AS employee_name, d.name AS department_name
				FROM {$table} p
				LEFT JOIN {$emp} e ON e.id = p.employee_id
				LEFT JOIN {$dept} d ON d.id = p.department_id
				WHERE {$where_sql} ORDER BY p.created_at DESC LIMIT %d OFFSET %d";
		$count_sql = "SELECT COUNT(*) FROM {$table} p LEFT JOIN {$emp} e ON e.id = p.employee_id WHERE {$where_sql}";

		$params_with_limit = array_merge( $params, array( $per_page, $offset ) );
		$items = $wpdb->get_results( $wpdb->prepare( $sql, $params_with_limit ) );
		$total = (int) ( empty( $params ) ? $wpdb->get_var( $count_sql ) : $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) );

		return array( 'items' => $items, 'total' => $total, 'pages' => (int) ceil( $total / $per_page ) );
	}

	/** كل المشاكل المطابقة للفلاتر بدون Pagination — تُستخدم للتصدير */
	public static function query_all( $args = array() ) {
		global $wpdb;
		$table = ET_Database::table( 'problems' );
		$emp   = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );

		$args = wp_parse_args( $args, array(
			'employee_id' => 0, 'department_id' => 0, 'date_from' => '', 'date_to' => '',
		) );

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['employee_id'] ) )   { $where[] = 'p.employee_id = %d'; $params[] = (int) $args['employee_id']; }
		if ( ! empty( $args['department_id'] ) ) { $where[] = 'p.department_id = %d'; $params[] = (int) $args['department_id']; }
		if ( ! empty( $args['date_from'] ) )     { $where[] = 'DATE(p.created_at) >= %s'; $params[] = $args['date_from']; }
		if ( ! empty( $args['date_to'] ) )       { $where[] = 'DATE(p.created_at) <= %s'; $params[] = $args['date_to']; }

		$where_sql = implode( ' AND ', $where );

		$sql = "SELECT p.*, e.name AS employee_name, d.name AS department_name
				FROM {$table} p
				LEFT JOIN {$emp} e ON e.id = p.employee_id
				LEFT JOIN {$dept} d ON d.id = p.department_id
				WHERE {$where_sql} ORDER BY p.created_at DESC";

		if ( empty( $params ) ) return $wpdb->get_results( $sql );
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	public static function update_admin_fields( $id, $data, $actor_name = '' ) {
		global $wpdb;
		$table   = ET_Database::table( 'problems' );
		$problem = self::get( $id );
		if ( ! $problem ) return new WP_Error( 'et_not_found', __( 'المشكلة غير موجودة.', 'employee-tracker' ) );

		$update_fields = array( 'updated_at' => current_time( 'mysql' ) );
		$actor = $actor_name ?: wp_get_current_user()->display_name;

		if ( isset( $data['status'] ) && in_array( $data['status'], self::STATUSES, true ) && $data['status'] !== $problem->status ) {
			self::log( $id, 'status_change', self::status_label( $problem->status ), self::status_label( $data['status'] ), sprintf( 'قام %s بتغيير الحالة.', $actor ) );
			$update_fields['status'] = $data['status'];
			if ( in_array( $data['status'], array( 'resolved', 'closed' ), true ) && empty( $problem->resolved_at ) ) {
				$update_fields['resolved_at'] = current_time( 'mysql' );
			}
		}
		if ( isset( $data['priority'] ) && in_array( $data['priority'], self::PRIORITIES, true ) && $data['priority'] !== $problem->priority ) {
			self::log( $id, 'priority_change', self::priority_label( $problem->priority ), self::priority_label( $data['priority'] ), sprintf( 'قام %s بتغيير الأولوية.', $actor ) );
			$update_fields['priority'] = $data['priority'];
		}
		if ( isset( $data['assigned_to'] ) && sanitize_text_field( $data['assigned_to'] ) !== $problem->assigned_to ) {
			self::log( $id, 'assigned', $problem->assigned_to, sanitize_text_field( $data['assigned_to'] ), sprintf( 'قام %s بتعيين المسؤول.', $actor ) );
			$update_fields['assigned_to'] = sanitize_text_field( $data['assigned_to'] );
		}
		if ( isset( $data['solution'] ) && ET_Security::sanitize_textarea( $data['solution'] ) !== $problem->solution ) {
			self::log( $id, 'solution_updated', '', '', sprintf( 'أضاف %s الحل/الملاحظة.', $actor ) );
			$update_fields['solution'] = ET_Security::sanitize_textarea( $data['solution'] );
		}

		if ( count( $update_fields ) > 1 ) {
			$wpdb->update( $table, $update_fields, array( 'id' => (int) $id ) );
		}
		return true;
	}

	public static function log( $problem_id, $action, $old_value, $new_value, $notes = '' ) {
		global $wpdb;
		$table = ET_Database::table( 'problem_logs' );
		$wpdb->insert( $table, array(
			'problem_id' => (int) $problem_id,
			'action'     => sanitize_text_field( $action ),
			'old_value'  => sanitize_text_field( $old_value ),
			'new_value'  => sanitize_text_field( $new_value ),
			'notes'      => sanitize_text_field( $notes ),
			'created_at' => current_time( 'mysql' ),
		) );
	}

	public static function history( $problem_id ) {
		global $wpdb;
		$table = ET_Database::table( 'problem_logs' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE problem_id = %d ORDER BY created_at ASC", $problem_id ) );
	}

	public static function count_open() {
		global $wpdb;
		$table = ET_Database::table( 'problems' );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status NOT IN ('resolved','closed')" );
	}

	public static function count_critical_open() {
		global $wpdb;
		$table = ET_Database::table( 'problems' );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status NOT IN ('resolved','closed') AND priority = 'critical'" );
	}

	public static function count_today() {
		global $wpdb;
		$table = ET_Database::table( 'problems' );
		$today = current_time( 'Y-m-d' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE DATE(created_at) = %s", $today ) );
	}

	public static function most_recurring( $limit = 5 ) {
		global $wpdb;
		$table = ET_Database::table( 'problems' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT title, COUNT(*) AS occurrences FROM {$table} GROUP BY title HAVING occurrences > 1 ORDER BY occurrences DESC LIMIT %d",
			$limit
		) );
	}
}

/* =========================================================================
   7.6) ET_WeeklyTasks — مهام أسبوعية تحددها الإدارة لكل موظف، ويعلّمها الموظف "منجزة"
   ========================================================================= */
class ET_WeeklyTasks {

	/** أيام أسبوع العمل المعتمدة (الأحد إلى الخميس فقط) */
	const DAYS = array( 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday' );

	/** مستويات الأهمية المتاحة للمهمة */
	const PRIORITIES = array( 'low', 'medium', 'high', 'critical' );

	/** بداية أسبوع العمل الحالي (الأحد) بصيغة Y-m-d حسب توقيت الموقع.
	 *  ملاحظة: لا نستخدم strtotime('sunday this week') لأنها بمنطق PHP (الأسبوع يبدأ اثنين)
	 *  تُرجع أحيانًا أحد الأسبوع القادم بدل أحد الأسبوع الحالي. الحساب هنا يطرح رقم يوم
	 *  الأسبوع (0=الأحد..6=السبت) من تاريخ اليوم فيعطي نفس الأحد لكل أيام الأسبوع بثبات. */
	public static function current_week_start() {
		$ts  = current_time( 'timestamp' );
		$dow = (int) date( 'w', $ts );
		return date( 'Y-m-d', strtotime( "-{$dow} days", $ts ) );
	}

	/** يحسم أي تاريخ مُدخل (من الإدارة، عبر متصفح قد يكون بتوقيت مختلف عن توقيت الموقع)
	 *  إلى "أحد" الأسبوع الصحيح حسب توقيت الموقع. هذا يمنع مشكلة حرجة: لو المتصفح حسب
	 *  بداية الأسبوع بتوقيت محلي مختلف عن توقيت السيرفر، تُحفظ المهمة بتاريخ لا يطابق
	 *  ما يبحث عنه استعلام "مهام الأسبوع الحالي" عند الموظف، فتظهر له المهمة بالبريد فقط
	 *  ولا تظهر أبدًا داخل المنصة رغم أنها محفوظة فعليًا في قاعدة البيانات. */
	public static function normalize_week_start( $date_str ) {
		$ts = strtotime( (string) $date_str );
		if ( ! $ts ) { return self::current_week_start(); }
		$dow = (int) date( 'w', $ts );
		return date( 'Y-m-d', strtotime( "-{$dow} days", $ts ) );
	}

	/** اسم اليوم بالعربي لأحد أيام أسبوع العمل (الأحد..الخميس)، أو "غير محدد" إن لم يُحدَّد */
	public static function day_label( $day ) {
		$map = array(
			'sunday'    => 'الأحد',
			'monday'    => 'الاثنين',
			'tuesday'   => 'الثلاثاء',
			'wednesday' => 'الأربعاء',
			'thursday'  => 'الخميس',
		);
		return $map[ $day ] ?? 'غير محدد';
	}

	/** مدى أهمية المهمة بالعربي */
	public static function priority_label( $priority ) {
		$map = array( 'low' => 'عادية', 'medium' => 'متوسطة', 'high' => 'عالية', 'critical' => 'عاجلة' );
		return $map[ $priority ] ?? $priority;
	}

	/** شارة تأخير محسوبة تلقائيًا من تاريخ الاستحقاق: "متأخرة X يوم" / "مستحقة اليوم" / "خلال X يوم"، لا شيء
	 *  لو المهمة بدون تاريخ استحقاق أو مكتملة أصلًا. تُستخدم بواجهتي الموظف والإدارة كتنبيه بصري فوري. */
	public static function urgency_badge( $due_date, $status ) {
		if ( empty( $due_date ) || in_array( $status, array( 'done', 'review' ), true ) ) return null;

		$today = current_time( 'Y-m-d' );
		$diff  = (int) floor( ( strtotime( $due_date ) - strtotime( $today ) ) / DAY_IN_SECONDS );

		if ( $diff < 0 )  return array( 'label' => 'متأخرة ' . abs( $diff ) . ' يوم', 'level' => 'overdue' );
		if ( $diff === 0 ) return array( 'label' => 'مستحقة اليوم', 'level' => 'today' );
		if ( $diff <= 2 )  return array( 'label' => 'خلال ' . $diff . ' يوم', 'level' => 'soon' );
		return array( 'label' => 'خلال ' . $diff . ' يوم', 'level' => 'normal' );
	}

	public static function create( $data ) {
		global $wpdb;
		$table    = ET_Database::table( 'weekly_tasks' );
		$day      = in_array( $data['task_day'] ?? '', self::DAYS, true ) ? $data['task_day'] : null;
		$priority = in_array( $data['priority'] ?? '', self::PRIORITIES, true ) ? $data['priority'] : 'medium';
		$wpdb->insert( $table, array(
			'employee_id'     => (int) $data['employee_id'],
			'department_id'   => ! empty( $data['department_id'] ) ? (int) $data['department_id'] : null,
			'week_start_date' => $data['week_start_date'],
			'task_day'        => $day,
			'title'           => $data['title'],
			'description'     => $data['description'] ?? '',
			'priority'        => $priority,
			'due_date'        => ! empty( $data['due_date'] ) ? $data['due_date'] : null,
			'status'          => 'pending',
			'created_at'      => current_time( 'mysql' ),
		) );
		$task_id = (int) $wpdb->insert_id;

		// كل مهمة تبدأ بعضو واحد (صاحبها الأصلي) — دوره الافتراضي "المسؤول الرئيسي"، إلا إذا مرّر المُنشئ
		// نصًا مخصصًا لـ"المطلوب منه" (role_label)، كما بنموذج إنشاء المهام المشتركة بتبويب "🗺️ المشاريع".
		// الإدارة تقدر أيضًا تضيف أعضاء آخرين لاحقًا من تبويب "متابعة المهام" لتصبح مهمة جماعية — هذا ما يجعل
		// عمود employee_id يبقى صالحًا للتوافق القديم بينما جدول task_members هو مصدر الحقيقة الفعلي لعضوية
		// المهمة من الآن فصاعدًا.
		$primary_role = trim( (string) ( $data['role_label'] ?? '' ) ) !== '' ? trim( (string) $data['role_label'] ) : 'المسؤول الرئيسي';
		ET_TaskMembers::add_member( $task_id, (int) $data['employee_id'], $primary_role );

		return $task_id;
	}

	public static function get( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'weekly_tasks' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function delete( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'weekly_tasks' );
		return $wpdb->delete( $table, array( 'id' => (int) $id ) );
	}

	/** يبدّل نسبة إنجاز الموظف نفسه بالمهمة (0 أو 100) — يتحقق أولًا أنه عضو فيها. حالة المهمة الإجمالية
	 *  تُكمَل تلقائيًا فقط عند وصول كل الأعضاء 100% (تُحسب داخل ET_TaskMembers::set_progress) */
	public static function set_completed( $id, $employee_id, $completed ) {
		if ( ! ET_TaskMembers::is_member( $id, $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		$just_completed = ET_TaskMembers::set_progress( $id, $employee_id, $completed ? 100 : 0 );
		if ( $completed && $just_completed ) {
			ET_TaskMembers::notify_member_completed( $id, $employee_id );
		}
		return true;
	}

	/** اعتماد الإدارة النهائي: ينقل مهمة من حالة "مراجعة" (كل الأعضاء أنجزوا 100%) إلى "مكتملة" فعليًا.
	 *  هذه الخطوة الوسيطة تمنع اعتبار المهمة منتهية فقط لأن الأرقام وصلت 100%، وتعطي الإدارة فرصة تدقيق أخيرة. */
	public static function approve( $id ) {
		global $wpdb;
		$task = self::get( $id );
		if ( ! $task ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( $task->status !== 'review' ) {
			return new WP_Error( 'et_not_review', __( 'هذه المهمة ليست بانتظار الاعتماد.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$table = ET_Database::table( 'weekly_tasks' );
		$wpdb->update( $table, array( 'status' => 'done', 'completed_at' => current_time( 'mysql' ) ), array( 'id' => (int) $id ) );
		ET_AuditLog::log( 'الإدارة اعتمدت إنجاز مهمة "' . $task->title . '" بشكل نهائي.' );
		return true;
	}

	/** الإدارة تفرض حالة موحّدة على كل أعضاء المهمة يدويًا من تبويب "متابعة المهام" — بما أن الإدارة نفسها من تنفّذ
	 *  هذا الإجراء، يُعتبر اعتمادًا ضمنيًا فوريًا (تُكمَل المهمة مباشرة بدون المرور بمرحلة "مراجعة" الوسيطة). */
	public static function set_status_admin( $id, $completed ) {
		global $wpdb;
		$task = self::get( $id );
		if ( ! $task ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		ET_TaskMembers::set_progress_all( $id, $completed ? 100 : 0 );
		if ( $completed ) {
			$table = ET_Database::table( 'weekly_tasks' );
			$wpdb->update( $table, array( 'status' => 'done', 'completed_at' => current_time( 'mysql' ) ), array( 'id' => (int) $id ) );
		}
		return true;
	}

	/** مهام أسبوع محدد (أو الأسبوع الحالي إن لم يُحدَّد) لكل الموظفين — لعرض تبويب "الإدارة" */
	/** بحث سريع عن مهام بالعنوان (أي أسبوع) — تُستخدم بمربع "ربط مهمة" في تبويب "المشاريع" حتى تُربط مهمة من أي أسبوع */
	public static function search_by_title( $query, $limit = 10 ) {
		global $wpdb;
		$table = ET_Database::table( 'weekly_tasks' );
		$emp   = ET_Database::table( 'employees' );
		$like  = '%' . $wpdb->esc_like( $query ) . '%';
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT t.*, e.name AS employee_name FROM {$table} t LEFT JOIN {$emp} e ON e.id = t.employee_id
			 WHERE t.title LIKE %s ORDER BY t.week_start_date DESC, t.id DESC LIMIT %d",
			$like, (int) $limit
		) );
	}

	public static function for_week( $week_start = '' ) {
		global $wpdb;
		$table = ET_Database::table( 'weekly_tasks' );
		$emp   = ET_Database::table( 'employees' );
		$week  = $week_start ?: self::current_week_start();
		$day_order = "FIELD(t.task_day,'sunday','monday','tuesday','wednesday','thursday')";

		return $wpdb->get_results( $wpdb->prepare(
			"SELECT t.*, e.name AS employee_name FROM {$table} t
			 LEFT JOIN {$emp} e ON e.id = t.employee_id
			 WHERE t.week_start_date = %s
			 ORDER BY e.name ASC, (t.task_day IS NULL OR t.task_day = '') ASC, {$day_order} ASC, t.id ASC",
			$week
		) );
	}
	/** مهام موظف معيّن — الآن تُحسب عبر عضويته في task_members (وليس فقط عمود employee_id)، حتى تظهر له
	 *  المهام الجماعية التي أُضيف لها لاحقًا كعضو، لا فقط المهام التي أنشأتها الإدارة له مباشرة. */
	public static function get_for_employee( $employee_id ) {
		global $wpdb;
		$table   = ET_Database::table( 'weekly_tasks' );
		$members = ET_Database::table( 'task_members' );
		$week    = self::current_week_start();

		// ترتيب: المهام المحددة الأيام أولاً بترتيب الأحد←الخميس، ثم غير المحددة أخيرًا
		$day_order = "FIELD(t.task_day,'sunday','monday','tuesday','wednesday','thursday')";

		// المهام المعتمدة نهائيًا (status = 'done') تُستبعد من هنا عمدًا فتختفي فورًا من صفحة الموظف
		// (قائمة "مهامي" ولوحة "لوحتي" معًا، لأن كلتيهما تُبنيان من نفس هذه النتيجة) بمجرد اعتماد
		// الإدارة لها نهائيًا — لا تبقى عالقة تُشوّش على مهامه الفعلية المتبقية. هذا لا يمس إطلاقًا
		// ما تراه الإدارة نفسها (صفحات ووردبريس + تبويب "الإدارة")، فهي تُستعلم من دالة for_week()
		// المنفصلة كليًا والتي تعرض كل المهام دائمًا بلا أي استثناء لأي حالة.
		$current = $wpdb->get_results( $wpdb->prepare(
			"SELECT t.* FROM {$table} t INNER JOIN {$members} m ON m.task_id = t.id
			 WHERE m.employee_id = %d AND t.week_start_date = %s AND t.status != 'done'
			 ORDER BY (t.task_day IS NULL OR t.task_day = '') ASC, {$day_order} ASC, t.id ASC",
			$employee_id, $week
		) );

		// ملاحظة إصلاح: كانت هذه الجملة تشترط status = 'pending' حرفيًا فقط، فأي مهمة مشتركة من أسبوع
		// سابق أنجز كل أعضائها 100% (تتحول حالتها تلقائيًا إلى 'review' بانتظار اعتماد الإدارة النهائي عبر
		// ET_TaskMembers::recalc_task_progress) كانت تسقط من هذا الاستعلام تمامًا — ولأن أسبوعها لم يعد
		// "الأسبوع الحالي" فهي تسقط من استعلام current أيضًا، فتختفي المهمة بالكامل من واجهة الموظف (قائمة
		// "مهامي"، لوحة "لوحتي"، وتبويب "طلب مساعدة" الذي يعتمد على نفس هذه القائمة) رغم أنها لم تُعتمد
		// نهائيًا بعد. الإصلاح: نعتبر أي مهمة لم تُعتمد نهائيًا ('pending' أو 'review') "معلّقة من أسبوع
		// سابق" ما دامت لم تصل status='done'.
		$previous_pending = $wpdb->get_results( $wpdb->prepare(
			"SELECT t.* FROM {$table} t INNER JOIN {$members} m ON m.task_id = t.id
			 WHERE m.employee_id = %d AND t.week_start_date < %s AND t.status IN ('pending','review')
			 ORDER BY t.week_start_date DESC, (t.task_day IS NULL OR t.task_day = '') ASC, {$day_order} ASC, t.id ASC",
			$employee_id, $week
		) );

		return array( 'current' => $current, 'previous_pending' => $previous_pending, 'week_start' => $week );
	}

	/**
	 * مهام أُسندت ليوم عمل محدد (تاريخ فعلي، وليس فقط اسم يوم) ولم تُنجز بعد نهائيًا — تشمل
	 * "قيد التنفيذ"/"متوقفة"/"لم تبدأ" لكن تستثني عمدًا "مراجعة" (الموظف أنجز وينتظر اعتماد
	 * الإدارة، فلا داعي لتذكيره) و"مكتملة". تُستخدم لتذكير الموظف صباح اليوم التالي بمهام
	 * الأمس الفائتة — مُجمَّعة حسب الموظف لدعم المهام الجماعية (أكثر من عضو بنفس المهمة).
	 *
	 * @param string $date تاريخ فعلي (Y-m-d)، عادة "أمس". يُحسم أسبوعه ويومه تلقائيًا حتى
	 *                     يعمل بشكل صحيح حتى لو "أمس" كان بأسبوع مختلف عن أسبوع اليوم
	 *                     (مثال: اليوم أحد ← أمس خميس الأسبوع الماضي).
	 * @return array مصفوفة مفهرسة بـ employee_id: { employee: {id,name,email}, tasks: [{id,title}] }
	 */
	public static function incomplete_by_employee_for_date( $date ) {
		global $wpdb;

		$ts = strtotime( (string) $date );
		if ( ! $ts ) return array();

		$day_name = strtolower( date( 'l', $ts ) );
		// نهاية الأسبوع (جمعة/سبت) — لا توجد مهام تُسند لهذين اليومين أصلاً، فلا داعي لأي استعلام
		if ( ! in_array( $day_name, array( 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday' ), true ) ) {
			return array();
		}

		$week_start = self::normalize_week_start( $date );
		$table      = ET_Database::table( 'weekly_tasks' );
		$members    = ET_Database::table( 'task_members' );
		$emp        = ET_Database::table( 'employees' );

		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT t.id, t.title, m.employee_id, e.name, e.email
			 FROM {$table} t
			 INNER JOIN {$members} m ON m.task_id = t.id
			 INNER JOIN {$emp} e ON e.id = m.employee_id
			 WHERE t.week_start_date = %s AND t.task_day = %s
			   AND t.status NOT IN ('done', 'review') AND e.status = 'active'
			 ORDER BY e.name ASC, t.id ASC",
			$week_start, $day_name
		) );

		$out = array();
		foreach ( $rows as $r ) {
			$eid = (int) $r->employee_id;
			if ( ! isset( $out[ $eid ] ) ) {
				$out[ $eid ] = array( 'employee' => array( 'id' => $eid, 'name' => $r->name, 'email' => $r->email ), 'tasks' => array() );
			}
			$out[ $eid ]['tasks'][] = array( 'id' => (int) $r->id, 'title' => $r->title );
		}
		return $out;
	}

	/**
	 * تُعيد كل المهام (من أي أسبوع) التي ما زالت غير منجزة حتى تاريخ معيّن — وليس فقط
	 * مهام يوم واحد بعينه. تُستخدم للتذكير اليومي المتكرر: أي مهمة استُحقت بالأمس أو
	 * قبله ولم تُنجز بعد تظهر هنا كل يوم إلى أن يُنجزها الموظف أو تُعلَّم كـ"قيد المراجعة".
	 *
	 * @param string $as_of التاريخ المرجعي (YYYY-MM-DD) — تُحسب كل مهمة استحقاقها في هذا التاريخ أو قبله.
	 * @return array مصفوفة مجمّعة بنفس شكل incomplete_by_employee_for_date(): { employee_id => { employee, tasks } }
	 */
	public static function incomplete_by_employee_as_of( $as_of ) {
		global $wpdb;

		$as_of_ts = strtotime( (string) $as_of );
		if ( ! $as_of_ts ) return array();

		$table   = ET_Database::table( 'weekly_tasks' );
		$members = ET_Database::table( 'task_members' );
		$emp     = ET_Database::table( 'employees' );

		$rows = $wpdb->get_results(
			"SELECT t.id, t.title, t.week_start_date, t.task_day, t.due_date, m.employee_id, e.name, e.email
			 FROM {$table} t
			 INNER JOIN {$members} m ON m.task_id = t.id
			 INNER JOIN {$emp} e ON e.id = m.employee_id
			 WHERE t.status NOT IN ('done', 'review') AND e.status = 'active'
			 ORDER BY e.name ASC, t.id ASC"
		);

		$day_offset = array( 'sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4 );

		$out = array();
		foreach ( $rows as $r ) {
			if ( ! empty( $r->due_date ) ) {
				$task_date = $r->due_date;
			} else {
				$offset    = isset( $day_offset[ $r->task_day ] ) ? $day_offset[ $r->task_day ] : 4;
				$task_date = date( 'Y-m-d', strtotime( '+' . $offset . ' days', strtotime( $r->week_start_date ) ) );
			}

			if ( strtotime( $task_date ) > $as_of_ts ) continue; // لم يحن استحقاقها بعد

			$eid = (int) $r->employee_id;
			if ( ! isset( $out[ $eid ] ) ) {
				$out[ $eid ] = array( 'employee' => array( 'id' => $eid, 'name' => $r->name, 'email' => $r->email ), 'tasks' => array() );
			}
			$out[ $eid ]['tasks'][] = array( 'id' => (int) $r->id, 'title' => $r->title );
		}
		return $out;
	}

	/**
	 * تقرير أداء المهام: لكل موظف (أو موظف واحد محدد فقط) — عدد المهام المسندة له ضمن نطاق
	 * تاريخ يجمع أسبوعًا واحدًا أو عدة أسابيع معًا (عبر عضويته الفعلية بـ task_members، فتُحتسب
	 * له المهام الجماعية أيضًا)، المنجزة منها، ونوعان من "المتأخرة": حسب تاريخ الاستحقاق المحدد
	 * لها (due_date) إن وُجد، وحسب يوم العمل الفعلي الذي أُسندت له (task_day) بغض النظر عن وجود
	 * تاريخ استحقاق أصلاً. "قيد المراجعة" لا تُحتسب منجزة ولا متأخرة — الموظف أنجزها فعليًا
	 * وينتظر فقط اعتماد الإدارة النهائي، فلا يستحق أن تُحسب عليه كمهمة متأخرة.
	 *
	 * التاريخان يُحسمان تلقائيًا (نفس منطق normalize_week_start) لبداية أسبوع كل منهما، حتى
	 * يشمل النطاق كامل كل أسبوع "يلمسه" التاريخان — تمامًا كما لو اخترت "من" أي يوم بأسبوع
	 * و"إلى" أي يوم بأسبوع آخر لاحق، فتحصل على تقرير مجمّع لكل الأسابيع بينهما بحدودها كاملة.
	 *
	 * كل تصنيف (مسندة/منجزة/متأخرة بنوعيها) يحمل أيضًا قائمة المهام الفعلية التي تكوّنه
	 * (id، العنوان، اسم اليوم بالعربي، أسبوعها، حالتها) — حتى تقدر الإدارة تضغط على أي رقم
	 * بالتقرير وتشوف تفصيله فورًا بدل رقم مجرّد بلا تفاصيل.
	 *
	 * @param string $date_from   تاريخ بداية النطاق (Y-m-d).
	 * @param string $date_to     تاريخ نهاية النطاق (Y-m-d).
	 * @param int    $employee_id لو أكبر من صفر، يقتصر التقرير على هذا الموظف فقط.
	 * @return array مصفوفة عناصر: { employee_id, name, assigned, completed, delayed_due, delayed_day,
	 *               completion_percent, assigned_tasks, completed_tasks, delayed_due_tasks, delayed_day_tasks }
	 *               كل عنصر بقوائم المهام: { id, title, day_label, week_start_date, status }
	 */
	public static function employee_stats_for_range( $date_from, $date_to, $employee_id = 0 ) {
		global $wpdb;
		$table   = ET_Database::table( 'weekly_tasks' );
		$members = ET_Database::table( 'task_members' );
		$emp     = ET_Database::table( 'employees' );

		$week_from = self::normalize_week_start( $date_from );
		$week_to   = self::normalize_week_start( $date_to );
		if ( $week_from > $week_to ) {
			$tmp = $week_from; $week_from = $week_to; $week_to = $tmp;
		}

		$today      = current_time( 'Y-m-d' );
		$day_offset = array( 'sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4 );

		$where  = "t.week_start_date BETWEEN %s AND %s AND e.status = 'active'";
		$params = array( $week_from, $week_to );
		if ( (int) $employee_id > 0 ) {
			$where   .= ' AND m.employee_id = %d';
			$params[] = (int) $employee_id;
		}

		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT t.id AS task_id, t.title, t.week_start_date, t.status, t.due_date, t.task_day, m.employee_id, e.name
			 FROM {$table} t
			 INNER JOIN {$members} m ON m.task_id = t.id
			 INNER JOIN {$emp} e ON e.id = m.employee_id
			 WHERE {$where}
			 ORDER BY e.name ASC, t.week_start_date ASC",
			$params
		) );

		$out = array();
		foreach ( $rows as $r ) {
			$eid = (int) $r->employee_id;
			if ( ! isset( $out[ $eid ] ) ) {
				$out[ $eid ] = array(
					'employee_id'       => $eid,
					'name'              => $r->name,
					'assigned'          => 0,
					'completed'         => 0,
					'delayed_due'       => 0,
					'delayed_day'       => 0,
					'assigned_tasks'    => array(),
					'completed_tasks'   => array(),
					'delayed_due_tasks' => array(),
					'delayed_day_tasks' => array(),
				);
			}
			$task_info = array(
				'id'              => (int) $r->task_id,
				'title'           => $r->title,
				'day_label'       => self::day_label( $r->task_day ),
				'week_start_date' => $r->week_start_date,
				'status'          => $r->status,
			);

			$out[ $eid ]['assigned']++;
			$out[ $eid ]['assigned_tasks'][] = $task_info;

			if ( $r->status === 'done' ) {
				$out[ $eid ]['completed']++;
				$out[ $eid ]['completed_tasks'][] = $task_info;
				continue;
			}
			if ( $r->status === 'review' ) {
				continue; // أنجز فعليًا وبانتظار اعتماد فقط — لا يُحتسب متأخرًا
			}

			if ( ! empty( $r->due_date ) && $r->due_date < $today ) {
				$out[ $eid ]['delayed_due']++;
				$out[ $eid ]['delayed_due_tasks'][] = $task_info;
			}
			if ( isset( $day_offset[ $r->task_day ] ) ) {
				$task_date = date( 'Y-m-d', strtotime( '+' . $day_offset[ $r->task_day ] . ' days', strtotime( (string) $r->week_start_date ) ) );
				if ( $task_date < $today ) {
					$out[ $eid ]['delayed_day']++;
					$out[ $eid ]['delayed_day_tasks'][] = $task_info;
				}
			}
		}

		foreach ( $out as &$row ) {
			$row['completion_percent'] = $row['assigned'] > 0 ? (int) round( ( $row['completed'] / $row['assigned'] ) * 100 ) : 0;
		}
		unset( $row );

		return array_values( $out );
	}

	/** قائمة المهام لصفحة الإدارة مع فلاتر وترقيم صفحات */
	public static function query( $args = array() ) {
		global $wpdb;
		$table = ET_Database::table( 'weekly_tasks' );
		$emp   = ET_Database::table( 'employees' );
		$dept  = ET_Database::table( 'departments' );

		$args = wp_parse_args( $args, array(
			'employee_id' => 0, 'department_id' => 0, 'week_start_date' => '', 'task_day' => '', 'status' => '',
			'page' => 1, 'per_page' => 20,
		) );

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['employee_id'] ) )     { $where[] = 't.employee_id = %d'; $params[] = (int) $args['employee_id']; }
		if ( ! empty( $args['department_id'] ) )   { $where[] = 't.department_id = %d'; $params[] = (int) $args['department_id']; }
		if ( ! empty( $args['week_start_date'] ) ) { $where[] = 't.week_start_date = %s'; $params[] = $args['week_start_date']; }
		if ( ! empty( $args['task_day'] ) )        { $where[] = 't.task_day = %s'; $params[] = $args['task_day']; }
		if ( ! empty( $args['status'] ) )          { $where[] = 't.status = %s'; $params[] = $args['status']; }

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, (int) $args['per_page'] );
		$offset    = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		$count_sql = "SELECT COUNT(*) FROM {$table} t WHERE {$where_sql}";
		$total = (int) ( empty( $params ) ? $wpdb->get_var( $count_sql ) : $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) );

		$sql = "SELECT t.*, e.name AS employee_name, d.name AS department_name
				FROM {$table} t
				LEFT JOIN {$emp} e ON e.id = t.employee_id
				LEFT JOIN {$dept} d ON d.id = t.department_id
				WHERE {$where_sql}
				ORDER BY t.week_start_date DESC, (t.task_day IS NULL OR t.task_day = '') ASC,
				         FIELD(t.task_day,'sunday','monday','tuesday','wednesday','thursday') ASC, t.id DESC
				LIMIT %d OFFSET %d";
		$items_params = array_merge( $params, array( $per_page, $offset ) );
		$items = $wpdb->get_results( $wpdb->prepare( $sql, $items_params ) );

		return array( 'items' => $items, 'total' => $total, 'pages' => (int) ceil( $total / $per_page ) );
	}
}

/* =========================================================================
   6.45) ET_TaskUpdates — التحديث على مستوى المهمة نفسها (بدل الحالة وحدها):
   نسبة إنجاز + ما تم إنجازه + العمل الحالي + مشكلة إن وجدت + طلب مساعدة،
   وكل تحديث يبني "Timeline" للمهمة تراه الإدارة والموظف.
   ========================================================================= */
class ET_TaskUpdates {

	const WORK_STATUSES = array( 'started', 'in_progress', 'partial', 'need_help', 'problem', 'waiting_person', 'waiting_admin', 'done_part' );

	/** "حالة العمل الداخلية" — منفصلة عن حالة المهمة نفسها (pending/done)، توضح تحديدًا ماذا يفعل الموظف الآن */
	public static function work_status_label( $key ) {
		$labels = array(
			'started'        => 'بدأ العمل',
			'in_progress'    => 'يعمل عليها',
			'partial'        => 'أنجز جزءًا',
			'need_help'      => 'يحتاج مساعدة',
			'problem'        => 'ظهرت مشكلة',
			'waiting_person' => 'بانتظار شخص آخر',
			'waiting_admin'  => 'بانتظار الإدارة',
			'done_part'      => 'أكمل جزءه',
		);
		return $labels[ $key ] ?? $labels['in_progress'];
	}

	/** يضيف تحديثًا جديدًا لمهمة، يحدّث نسبة إنجاز العضو صاحب التحديث تحديدًا، ثم يُعاد حساب نسبة المهمة
	 *  الإجمالية كمتوسط كل الأعضاء (بدل الكتابة المباشرة فوق نسبة المهمة) — ضروري لدعم المهام الجماعية. */
	public static function add( $task_id, $employee_id, $data ) {
		global $wpdb;
		$table = ET_Database::table( 'task_updates' );

		$progress    = max( 0, min( 100, (int) ( $data['progress_percent'] ?? 0 ) ) );
		$work_status = in_array( $data['work_status'] ?? '', self::WORK_STATUSES, true ) ? $data['work_status'] : 'in_progress';

		$wpdb->insert( $table, array(
			'task_id'              => (int) $task_id,
			'employee_id'          => (int) $employee_id,
			'progress_percent'     => $progress,
			'work_status'          => $work_status,
			'achievements'         => $data['achievements'] ?? '',
			'current_work'         => $data['current_work'] ?? '',
			'has_problem'          => ! empty( $data['has_problem'] ) ? 1 : 0,
			'problem_description'  => $data['problem_description'] ?? '',
			'needs_help'           => ! empty( $data['needs_help'] ) ? 1 : 0,
			'help_description'     => $data['help_description'] ?? '',
			'created_at'           => current_time( 'mysql' ),
		) );

		$just_completed = ET_TaskMembers::set_progress( $task_id, $employee_id, $progress );
		if ( $just_completed ) {
			ET_TaskMembers::notify_member_completed( $task_id, $employee_id );
		}

		return (int) $wpdb->insert_id;
	}

	/** كل تحديثات مهمة واحدة مرتبة زمنيًا (الأقدم أولًا) — تُستخدم لبناء الـ Timeline */
	public static function for_task( $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_updates' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE task_id = %d ORDER BY id ASC", (int) $task_id
		) );
	}

	/** كل تحديثات اليوم عبر كل المهام والموظفين، مرتبة زمنيًا — تبني "Timeline موحّد" ليوم كامل بلوحة القيادة */
	public static function for_today() {
		global $wpdb;
		$table       = ET_Database::table( 'task_updates' );
		$tasks_table = ET_Database::table( 'weekly_tasks' );
		$emp         = ET_Database::table( 'employees' );
		$today       = current_time( 'Y-m-d' );

		return $wpdb->get_results( $wpdb->prepare(
			"SELECT u.*, t.title AS task_title, e.name AS employee_name
			 FROM {$table} u
			 INNER JOIN {$tasks_table} t ON t.id = u.task_id
			 LEFT JOIN {$emp} e ON e.id = u.employee_id
			 WHERE DATE(u.created_at) = %s
			 ORDER BY u.created_at ASC",
			$today
		) );
	}

	/** آخر تحديث لكل مهمة من مجموعة مهام — تُستخدم بقوائم المهام (بدون تحميل السجل كاملًا) */
	public static function latest_for_tasks( $task_ids ) {
		global $wpdb;
		$task_ids = array_filter( array_map( 'intval', (array) $task_ids ) );
		if ( empty( $task_ids ) ) return array();
		$table        = ET_Database::table( 'task_updates' );
		$placeholders = implode( ',', array_fill( 0, count( $task_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT u1.* FROM {$table} u1
			 INNER JOIN ( SELECT task_id, MAX(id) AS max_id FROM {$table} WHERE task_id IN ({$placeholders}) GROUP BY task_id ) u2
			 ON u1.task_id = u2.task_id AND u1.id = u2.max_id",
			$task_ids
		) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->task_id ] = $r; }
		return $out;
	}
}

/* =========================================================================
   6.46) ET_TaskMembers — "المهام الجماعية": أكثر من موظف على نفس المهمة، كل واحد
   له دور (مثلاً "المسؤول الرئيسي" / "مراجعة المحتوى" / "التصميم") ونسبة إنجاز مستقلة.
   نسبة إنجاز المهمة الإجمالية = متوسط تقدّم كل الأعضاء، وتُكمَل المهمة تلقائيًا فقط
   عندما يصل الجميع 100% — لا يكفي أن يُنجز عضو واحد فقط.
   ========================================================================= */
class ET_TaskMembers {

	/** يضيف موظفًا كعضو بمهمة (أو يحدّث دوره إن كان عضوًا أصلًا)، تُستدعى عند إنشاء المهمة وعند "➕ إضافة عضو" */
	public static function add_member( $task_id, $employee_id, $role_label = '' ) {
		global $wpdb;
		$table    = ET_Database::table( 'task_members' );
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE task_id = %d AND employee_id = %d", (int) $task_id, (int) $employee_id ) );

		if ( $existing ) {
			if ( $role_label !== '' ) {
				$wpdb->update( $table, array( 'role_label' => $role_label ), array( 'id' => $existing->id ) );
			}
			return (int) $existing->id;
		}

		$wpdb->insert( $table, array(
			'task_id'          => (int) $task_id,
			'employee_id'      => (int) $employee_id,
			'role_label'       => $role_label,
			'progress_percent' => 0,
			'created_at'       => current_time( 'mysql' ),
		) );
		self::recalc_task_progress( $task_id );
		return (int) $wpdb->insert_id;
	}

	/** يزيل عضوًا من مهمة — يرفض إزالة آخر عضو، لأن كل مهمة يجب أن يبقى لها مسؤول واحد على الأقل */
	public static function remove_member( $task_id, $employee_id ) {
		global $wpdb;
		if ( self::count_for_task( $task_id ) <= 1 ) {
			return new WP_Error( 'et_last_member', __( 'لا يمكن إزالة آخر عضو من المهمة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$table = ET_Database::table( 'task_members' );
		$wpdb->delete( $table, array( 'task_id' => (int) $task_id, 'employee_id' => (int) $employee_id ) );
		self::recalc_task_progress( $task_id );
		return true;
	}

	/** "نقل المسؤولية": يحوّل مسؤولية جزء (أو كل) المهمة من موظف لآخر — يضيف الموظف الجديد بنفس نسبة تقدّم
	 *  الموظف القديم (بدل ما يبدأ من صفر)، ثم يزيل الموظف القديم من المهمة. تُسجَّل كتحديث في Timeline المهمة
	 *  حتى يبقى أثر واضح لمن استلم من مين ومتى — يطابق فكرة "سارة انضمت للمهمة" بالوثيقة الأصلية. */
	public static function transfer_member( $task_id, $from_employee_id, $to_employee_id, $role_label = '' ) {
		global $wpdb;
		$table = ET_Database::table( 'task_members' );

		$from = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE task_id = %d AND employee_id = %d", (int) $task_id, (int) $from_employee_id ) );
		if ( ! $from ) {
			return new WP_Error( 'et_not_found', __( 'هذا الموظف ليس عضوًا في المهمة أصلًا.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		self::add_member( $task_id, $to_employee_id, $role_label ?: $from->role_label );
		self::set_progress( $task_id, $to_employee_id, (int) $from->progress_percent );

		if ( self::count_for_task( $task_id ) > 1 ) {
			self::remove_member( $task_id, $from_employee_id );
		}

		return true;
	}

	public static function count_for_task( $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_members' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE task_id = %d", (int) $task_id ) );
	}

	public static function is_member( $task_id, $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_members' );
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE task_id = %d AND employee_id = %d", (int) $task_id, (int) $employee_id ) );
	}

	/** كل أعضاء مهمة واحدة مع أسمائهم، مرتبين حسب وقت الانضمام (الأقدم أولًا) */
	public static function for_task( $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_members' );
		$emp   = ET_Database::table( 'employees' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT m.*, e.name AS employee_name FROM {$table} m LEFT JOIN {$emp} e ON e.id = m.employee_id WHERE m.task_id = %d ORDER BY m.id ASC",
			(int) $task_id
		) );
	}

	/** أعضاء عدة مهام دفعة واحدة، مصنّفين حسب task_id — لتفادي استعلام منفصل لكل مهمة بقوائم المهام */
	public static function for_tasks( $task_ids ) {
		global $wpdb;
		$task_ids = array_filter( array_map( 'intval', (array) $task_ids ) );
		if ( empty( $task_ids ) ) return array();
		$table        = ET_Database::table( 'task_members' );
		$emp          = ET_Database::table( 'employees' );
		$placeholders = implode( ',', array_fill( 0, count( $task_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT m.*, e.name AS employee_name FROM {$table} m LEFT JOIN {$emp} e ON e.id = m.employee_id WHERE m.task_id IN ({$placeholders}) ORDER BY m.id ASC",
			$task_ids
		) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->task_id ][] = $r; }
		return $out;
	}

	/** يحدّث نسبة إنجاز عضو معيّن بمهمة (يُنشئ عضويته تلقائيًا إن لم تكن موجودة)، ثم يعيد حساب نسبة المهمة الإجمالية */
	/** يحدّث نسبة إنجاز عضو معيّن، ثم يُعيد true فقط إذا كان هذا هو "أول" وصول فعلي لـ100% (وليس تكرارًا لحفظ
	 *  سابق كان أصلاً 100%) — تعتمد عليها notify_member_completed() لتفادي تكرار بريد/إشعار "تم الإنجاز". */
	public static function set_progress( $task_id, $employee_id, $progress ) {
		global $wpdb;
		$table    = ET_Database::table( 'task_members' );
		$progress = max( 0, min( 100, (int) $progress ) );
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, progress_percent FROM {$table} WHERE task_id = %d AND employee_id = %d", (int) $task_id, (int) $employee_id ) );
		$was_complete = $existing && (int) $existing->progress_percent >= 100;

		if ( $existing ) {
			$wpdb->update( $table, array( 'progress_percent' => $progress ), array( 'id' => $existing->id ) );
		} else {
			$wpdb->insert( $table, array(
				'task_id' => (int) $task_id, 'employee_id' => (int) $employee_id,
				'role_label' => '', 'progress_percent' => $progress, 'created_at' => current_time( 'mysql' ),
			) );
		}
		self::recalc_task_progress( $task_id );

		return ( $progress >= 100 && ! $was_complete );
	}

	/** يُرسل إشعارًا داخليًا (🔔) وبريدًا للإدارة (نفس إعداد "بريد الإشعارات" المستخدم لملخص التحديث اليومي)
	 *  عندما ينجز موظف مهمته الفردية بالكامل، أو جزءه من مهمة مشتركة — يُستدعى فقط عند أول وصول فعلي لـ100%. */
	public static function notify_member_completed( $task_id, $employee_id ) {
		$task = ET_WeeklyTasks::get( $task_id );
		$emp  = ET_Employees::get( $employee_id );
		if ( ! $task || ! $emp ) return;

		$is_shared = self::count_for_task( $task_id ) > 1;
		$message = $is_shared
			? ( '✅ ' . $emp->name . ' أنجز جزءه من المهمة المشتركة "' . $task->title . '"' )
			: ( '✅ ' . $emp->name . ' أنجز مهمة "' . $task->title . '"' );

		// كل خطوة من الخطوات الثلاث التالية (الإشعار الداخلي، إنشاء صف "تحديث يومي" تلقائي، إرسال البريد)
		// مستقلة تمامًا ومُغلَّفة بـ try/catch خاص بها — فلو فشلت واحدة منها لأي سبب غير متوقع (خطأ بقاعدة
		// بيانات حقيقية تختلف عن بيئة الاختبار، إضافة أخرى بالموقع تتعارض معها، إلخ) لا تمنع الخطوتين
		// الأخريين من التنفيذ. قبل هذا التعديل: أي استثناء بمنتصف الدالة كان يوقف تنفيذها بالكامل بصمت (لا
		// رسالة خطأ تصل للموظف ولا للإدارة) فيبدو الأمر وكأن "شيئًا لم يحدث إطلاقًا" رغم نجاح تسجيل إنجاز
		// الموظف فعليًا بقاعدة البيانات — وتحديدًا كان بإمكان هذا أن يمنع وصول بريد الإدارة تحديدًا لو فشلت
		// خطوة إنشاء صف "التحديث التلقائي" التي تسبقه بالكود.
		try {
			// إشعار داخلي فوري (🔔 بلوحة الإدارة) — يبقى نصًا مختصرًا كما كان.
			ET_Notifications::create_for_admin( $message );
		} catch ( \Throwable $e ) {
			error_log( '[ET_TaskMembers::notify_member_completed] فشل إنشاء الإشعار الداخلي: ' . $e->getMessage() );
		}

		// بدل إرسال نص الإشعار المختصر وحده بالبريد، نُعامل تعليم المهمة "منجزة" كخيار ثانٍ كامل مقابل
		// كتابة تحديث يدوي: نُنشئ "تحديثًا يوميًا" فعليًا (source='task_auto') يُحتسب بنفس احتساب "هل
		// أرسل تحديثه اليوم؟" (يخرجه من قائمة "لم يرسلوا تحديث اليوم"، يظهر بتقرير التحديثات اليومية عند
		// الإدارة، ويُحسب بسلسلة الالتزام) تمامًا كالتحديث اليدوي — ثم نرسل البريد بنفس صيغة "✅ تحديث
		// يومي جديد" الكاملة، لا مجرد جملة إنجاز مختصرة، فيصل للإدارة كأن الموظف سجّل تحديثه اليدوي فعليًا.
		// كل مهمة تُعلَّم منجزة تُنشئ تحديثها المستقل الخاص بها (لا تُدمَج مع تحديثات أخرى بنفس اليوم).
		$achievements = '';
		try {
			global $wpdb;
			$members_table = ET_Database::table( 'task_members' );
			$role_label = $wpdb->get_var( $wpdb->prepare(
				"SELECT role_label FROM {$members_table} WHERE task_id = %d AND employee_id = %d", (int) $task_id, (int) $employee_id
			) );

			$achievements = $is_shared
				? ( 'أنجز جزءه من المهمة المشتركة "' . $task->title . '"' . ( $role_label ? ( ' — المطلوب منه: ' . $role_label ) : '' ) )
				: ( 'أنجز مهمة "' . $task->title . '"' );

			ET_Updates::create( $employee_id, array( 'achievements' => $achievements, 'current_tasks' => '', 'source' => 'task_auto' ) );
		} catch ( \Throwable $e ) {
			error_log( '[ET_TaskMembers::notify_member_completed] فشل إنشاء صف التحديث التلقائي: ' . $e->getMessage() );
			if ( $achievements === '' ) {
				$achievements = $is_shared
					? ( 'أنجز جزءه من المهمة المشتركة "' . $task->title . '"' )
					: ( 'أنجز مهمة "' . $task->title . '"' );
			}
		}

		try {
			$department = $emp->department_id ? ET_Departments::get( $emp->department_id ) : null;
			$dept_name  = $department ? $department->name : '—';
			$auto_data  = array( 'achievements' => $achievements, 'current_tasks' => '', 'source' => 'task_auto' );
			// نستدعي بالوضع التشخيصي (نفس وضع زر "إرسال بريد تجريبي") بدل الوضع الصامت المعتاد، لنعرف
			// فعليًا هل نجح الإرسال أم لا، ونُسجّل النتيجة الحقيقية بسجل التدقيق المرئي للإدارة (🗂️ سجل
			// التدقيق بلوحة الإدارة) — بدل الاكتفاء بسجل أخطاء الخادم (error_log) الذي لا يصل إليه المستخدم
			// عادة. هذا يحوّل سؤال "ليش ما وصل بريد إنجاز المهمة؟" من تخمين إلى دليل واضح يراه بنفسه فورًا
			// بعد أي محاولة تعليم مهمة "منجزة" — بلا أي تغيير على وقت أو طريقة الإرسال الفعلي نفسه.
			// عنوان البريد نفسه يحمل اسم المهمة صراحة (بدل العنوان الثابت الموحّد بالإعدادات) — حتى تتعرف
			// الإدارة على أي مهمة يخص البريد من عنوانه مباشرة بصندوق الوارد، دون الحاجة لفتح الرسالة.
			$mail_subject = 'مهمة "' . $task->title . '" — بانتظار اعتماد الإدارة ✅';
			$mail_diag = ET_EmailNotify::notify_admin( ET_Updates::build_summary_message( $emp, $dept_name, $auto_data, true ), true, $mail_subject );
			// نتحقق من تفعيل إشعار البريد صراحة (لا من شكل نتيجة $mail_diag) قبل الكتابة بسجل التدقيق:
			// عند التعطيل المقصود، notify_admin() بالوضع التشخيصي يرجع أيضًا مصفوفة (ok=false) لا null —
			// فلو اعتمدنا على شكل النتيجة فقط لسجّلنا "فشل" زائف في كل مرة رغم أن هذا وضع مقصود ومعروف
			// مسبقًا للإدارة، وليس عطلاً يستحق إغراق السجل به.
			if ( ! empty( ET_Settings::get()['email_notify_enabled'] ) ) {
				if ( ! empty( $mail_diag['ok'] ) ) {
					ET_AuditLog::log( '📧 نجح إرسال بريد إنجاز مهمة "' . $task->title . '" (' . $emp->name . ') إلى ' . $mail_diag['to'] . '.' );
				} else {
					ET_AuditLog::log( '⚠️ فشل إرسال بريد إنجاز مهمة "' . $task->title . '" (' . $emp->name . '): ' . ( $mail_diag['error'] ?? 'سبب غير معروف.' ) );
				}
			}
		} catch ( \Throwable $e ) {
			error_log( '[ET_TaskMembers::notify_member_completed] فشل إرسال بريد الإدارة: ' . $e->getMessage() );
			ET_AuditLog::log( '⚠️ خطأ غير متوقع أثناء محاولة إرسال بريد إنجاز مهمة "' . $task->title . '": ' . $e->getMessage() );
		}
	}

	/** يفرض نسبة موحّدة (0 أو 100) على كل أعضاء مهمة دفعة واحدة — تُستخدم عند تبديل الإدارة لحالة المهمة يدويًا */
	public static function set_progress_all( $task_id, $progress ) {
		global $wpdb;
		$table = ET_Database::table( 'task_members' );
		$wpdb->update( $table, array( 'progress_percent' => max( 0, min( 100, (int) $progress ) ) ), array( 'task_id' => (int) $task_id ) );
		self::recalc_task_progress( $task_id );
	}

	/** يعيد حساب نسبة إنجاز المهمة الإجمالية = متوسط تقدّم كل الأعضاء، وتُكمَل المهمة تلقائيًا فقط عندما يصل الجميع 100% */
	public static function recalc_task_progress( $task_id ) {
		global $wpdb;
		$table       = ET_Database::table( 'task_members' );
		$tasks_table = ET_Database::table( 'weekly_tasks' );

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT progress_percent FROM {$table} WHERE task_id = %d", (int) $task_id ) );
		if ( empty( $rows ) ) return;

		$sum = 0; $all_done = true;
		foreach ( $rows as $r ) {
			$sum += (int) $r->progress_percent;
			if ( (int) $r->progress_percent < 100 ) $all_done = false;
		}
		$avg = (int) round( $sum / count( $rows ) );

		$update_fields = array( 'progress_percent' => $avg );
		if ( $all_done ) {
			// وصول الجميع لـ100% لا يُكمل المهمة تلقائيًا بعد الآن — تنتقل إلى "مراجعة" بانتظار اعتماد نهائي
			// من الإدارة (ET_WeeklyTasks::approve)، تمامًا مثل خطوة "مراجعة واعتماد" في نموذج سير العمل.
			$current = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM {$tasks_table} WHERE id = %d", (int) $task_id ) );
			if ( ! $current || $current->status !== 'done' ) {
				$update_fields['status'] = 'review';
			}
		} else {
			// لو كانت المهمة قيد المراجعة أو مكتملة سابقًا وتراجع أحد الأعضاء (عدّل نسبته لأقل من 100)،
			// نعيدها "قيد التنفيذ" لتعكس الواقع
			$current = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM {$tasks_table} WHERE id = %d", (int) $task_id ) );
			if ( $current && in_array( $current->status, array( 'done', 'review' ), true ) ) {
				$update_fields['status']       = 'pending';
				$update_fields['completed_at'] = null;
			}
		}
		$wpdb->update( $tasks_table, $update_fields, array( 'id' => (int) $task_id ) );
	}
}

/* =========================================================================
   6.47) ET_Projects — "خريطة سير العمل": مشروع يجمع عدة مهام أسبوعية بترتيب متسلسل
   (مهمة 1 ← مهمة 2 ← مهمة 3...)، بحيث تظهر الإدارة أين توقف العمل ولماذا، بدل جدول
   طويل منفصل. أي مهمة تتوقف تُعتبر كل المهام التالية لها "معلّقة" حتى تُنجَز.
   ========================================================================= */
class ET_Projects {

	public static function create( $title, $description = '' ) {
		global $wpdb;
		$table = ET_Database::table( 'projects' );
		$wpdb->insert( $table, array(
			'title'       => $title,
			'description' => $description,
			'status'      => 'active',
			'created_at'  => current_time( 'mysql' ),
		) );
		return (int) $wpdb->insert_id;
	}

	public static function get( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'projects' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) );
	}

	/** كل المشاريع مع عدد مهامها ونسبة إنجازها الإجمالية (متوسط نسب مهامها) — لعرض قائمة تبويب "المشاريع" */
	public static function all_with_summary() {
		global $wpdb;
		$table       = ET_Database::table( 'projects' );
		$tasks_table = ET_Database::table( 'weekly_tasks' );

		$projects = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC" );
		foreach ( $projects as $p ) {
			$tasks = $wpdb->get_results( $wpdb->prepare( "SELECT status, progress_percent FROM {$tasks_table} WHERE project_id = %d", $p->id ) );
			$p->tasks_count = count( $tasks );
			$p->done_count  = count( array_filter( $tasks, function ( $t ) { return $t->status === 'done'; } ) );
			$p->progress_percent = $tasks ? (int) round( array_sum( wp_list_pluck( $tasks, 'progress_percent' ) ) / count( $tasks ) ) : 0;
		}
		return $projects;
	}

	/** يربط مهمة موجودة بمشروع في ترتيب مُحدَّد؛ إن لم يُحدَّد ترتيب، تُوضع بنهاية السلسلة تلقائيًا */
	public static function link_task( $project_id, $task_id, $sequence_order = null ) {
		global $wpdb;
		$tasks_table = ET_Database::table( 'weekly_tasks' );

		if ( $sequence_order === null ) {
			$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(sequence_order) FROM {$tasks_table} WHERE project_id = %d", (int) $project_id ) );
			$sequence_order = $max + 1;
		}

		$wpdb->update( $tasks_table, array(
			'project_id'     => (int) $project_id,
			'sequence_order' => (int) $sequence_order,
		), array( 'id' => (int) $task_id ) );
	}

	public static function unlink_task( $task_id ) {
		global $wpdb;
		$tasks_table = ET_Database::table( 'weekly_tasks' );
		$wpdb->update( $tasks_table, array( 'project_id' => null, 'sequence_order' => null ), array( 'id' => (int) $task_id ) );
	}

	/** سلسلة مهام المشروع بالترتيب، مع حالة كل مهمة على "خريطة سير العمل": مكتملة / متوقفة (فيها مشكلة) /
	 *  معلّقة (بانتظار المهمة السابقة) / قيد التنفيذ / لم تبدأ — هذا ما يُبنى منه العرض البصري للسلسلة. */
	public static function chain_for_project( $project_id ) {
		global $wpdb;
		$tasks_table = ET_Database::table( 'weekly_tasks' );
		$emp         = ET_Database::table( 'employees' );

		$tasks = $wpdb->get_results( $wpdb->prepare(
			"SELECT t.*, e.name AS employee_name FROM {$tasks_table} t LEFT JOIN {$emp} e ON e.id = t.employee_id
			 WHERE t.project_id = %d ORDER BY t.sequence_order ASC, t.id ASC",
			(int) $project_id
		) );

		$ids           = wp_list_pluck( $tasks, 'id' );
		$latest_update = ET_TaskUpdates::latest_for_tasks( $ids );
		$members_map   = ET_TaskMembers::for_tasks( $ids );

		$chain = array();
		$previous_done = true; // أول مهمة بالسلسلة لا تنتظر شيئًا
		foreach ( $tasks as $t ) {
			$latest  = $latest_update[ (int) $t->id ] ?? null;
			$members = $members_map[ (int) $t->id ] ?? array();
			$is_done = $t->status === 'done';

			if ( ! $previous_done ) {
				$node_state  = 'blocked';
				$node_reason = 'معلّقة بسبب عدم اكتمال المهمة السابقة';
			} elseif ( $is_done ) {
				$node_state  = 'done';
				$node_reason = '';
			} elseif ( $latest && $latest->has_problem && $latest->problem_description ) {
				$node_state  = 'stuck';
				$node_reason = $latest->problem_description;
			} elseif ( (int) $t->progress_percent > 0 ) {
				$node_state  = 'in_progress';
				$node_reason = '';
			} else {
				$node_state  = 'not_started';
				$node_reason = '';
			}

			$chain[] = array(
				'id'               => (int) $t->id,
				'title'            => $t->title,
				'status'           => $t->status,
				'progress_percent' => (int) $t->progress_percent,
				'employee_name'    => $t->employee_name ?: '—',
				'members'          => array_map( function ( $m ) {
					return array( 'name' => $m->employee_name ?: '—', 'progress_percent' => (int) $m->progress_percent );
				}, $members ),
				'node_state'       => $node_state,
				'node_reason'      => $node_reason,
			);

			// المهمة التالية "معلّقة" إن لم تكن هذه المهمة مكتملة، بصرف النظر عن سبب عدم اكتمالها
			$previous_done = $is_done;
		}

		return $chain;
	}

	/** خريطة id←title لمجموعة مشاريع دفعة واحدة — تُستخدم بقوائم المهام لعرض اسم المشروع الذي تتبعه كل مهمة */
	public static function titles_map( $project_ids ) {
		global $wpdb;
		$project_ids = array_filter( array_unique( array_map( 'intval', (array) $project_ids ) ) );
		if ( empty( $project_ids ) ) return array();
		$table        = ET_Database::table( 'projects' );
		$placeholders = implode( ',', array_fill( 0, count( $project_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, title FROM {$table} WHERE id IN ({$placeholders})", $project_ids ) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->id ] = $r->title; }
		return $out;
	}
}

/* =========================================================================
   6.5) ET_TaskComments — تعليقات متابعة الإدارة على كل مهمة أسبوعية (تظهر للموظف أيضًا)
   ========================================================================= */
class ET_TaskComments {

	public static function add( $task_id, $message, $author = 'الإدارة' ) {
		global $wpdb;
		$table = ET_Database::table( 'task_comments' );
		$wpdb->insert( $table, array(
			'task_id'    => (int) $task_id,
			'author'     => $author ?: 'الإدارة',
			'message'    => $message,
			'created_at' => current_time( 'mysql' ),
		) );
		return (int) $wpdb->insert_id;
	}

	public static function for_task( $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_comments' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE task_id = %d ORDER BY id ASC", (int) $task_id
		) );
	}

	/** يجلب تعليقات عدة مهام دفعة واحدة، مُصنَّفة حسب task_id، لتفادي استعلام منفصل لكل مهمة */
	public static function for_tasks( $task_ids ) {
		global $wpdb;
		$task_ids = array_filter( array_map( 'intval', (array) $task_ids ) );
		if ( empty( $task_ids ) ) return array();
		$table        = ET_Database::table( 'task_comments' );
		$placeholders = implode( ',', array_fill( 0, count( $task_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE task_id IN ({$placeholders}) ORDER BY id ASC", $task_ids
		) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->task_id ][] = $r; }
		return $out;
	}
}

/* =========================================================================
   6.6) ET_UpdateComments — تعليقات الإدارة على التحديثات اليومية المرسلة من الموظفين
   (تظهر في قسم "المهام المرسلة" بتبويب الإدارة، وتصل للموظف في واجهته)
   ========================================================================= */
class ET_UpdateComments {

	public static function add( $update_id, $message, $author = 'الإدارة' ) {
		global $wpdb;
		$table = ET_Database::table( 'update_comments' );
		$wpdb->insert( $table, array(
			'update_id'  => (int) $update_id,
			'author'     => $author ?: 'الإدارة',
			'message'    => $message,
			'created_at' => current_time( 'mysql' ),
		) );
		return (int) $wpdb->insert_id;
	}

	public static function for_update( $update_id ) {
		global $wpdb;
		$table = ET_Database::table( 'update_comments' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE update_id = %d ORDER BY id ASC", (int) $update_id
		) );
	}

	/** يجلب تعليقات عدة تحديثات دفعة واحدة، مُصنَّفة حسب update_id، لتفادي استعلام منفصل لكل تحديث */
	public static function for_updates( $update_ids ) {
		global $wpdb;
		$update_ids = array_filter( array_map( 'intval', (array) $update_ids ) );
		if ( empty( $update_ids ) ) return array();
		$table        = ET_Database::table( 'update_comments' );
		$placeholders = implode( ',', array_fill( 0, count( $update_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE update_id IN ({$placeholders}) ORDER BY id ASC", $update_ids
		) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->update_id ][] = $r; }
		return $out;
	}

	/** عدد التحديثات (المهام المرسلة) التي أرسل عليها الموظف الحالي تعليقًا واحدًا على الأقل — تُستخدم لشارة العدّاد بواجهة الموظف */
	public static function count_for_employee( $employee_id ) {
		global $wpdb;
		$table   = ET_Database::table( 'update_comments' );
		$updates = ET_Database::table( 'daily_updates' );
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(DISTINCT c.update_id) FROM {$table} c INNER JOIN {$updates} u ON u.id = c.update_id WHERE u.employee_id = %d",
			(int) $employee_id
		) );
	}
}

/* =========================================================================
   6.7) ET_Performance — مستوى الأداء الشهري لكل موظف، محسوب تلقائيًا من:
   1) إنجاز المهام الأسبوعية في وقتها (50%)
   2) الانتظام في إرسال التحديث اليومي (30%)
   3) قلة المشاكل/طلبات المساعدة المتكررة (20%)
   يظهر للإدارة (كل الموظفين) وللموظف نفسه (تفاصيله فقط) بنفس الحساب حتى يشجعه على التطوير.
   ========================================================================= */
class ET_Performance {

	const WEIGHT_TASKS       = 0.5;
	const WEIGHT_CONSISTENCY = 0.3;
	const WEIGHT_QUALITY     = 0.2;

	/** يحسب مستوى أداء موظف واحد لشهر مُحدد ويرجع تفصيلًا كاملًا قابل للعرض */
	public static function calculate( $employee_id, $year, $month ) {
		global $wpdb;

		$year  = (int) $year;
		$month = max( 1, min( 12, (int) $month ) );

		$month_start   = sprintf( '%04d-%02d-01', $year, $month );
		$days_in_month = (int) date( 't', strtotime( $month_start ) );
		$month_end     = sprintf( '%04d-%02d-%02d', $year, $month, $days_in_month );
		$today         = current_time( 'Y-m-d' );
		$range_end     = ( $month_end < $today ) ? $month_end : $today;

		$result = array(
			'employee_id'   => (int) $employee_id,
			'year'          => $year,
			'month'         => $month,
			'overall_score' => null,
			'level'         => 'لا توجد بيانات كافية بعد',
			'level_color'   => 'gray',
			'breakdown'     => array(
				'tasks'       => array( 'score' => null, 'on_time' => 0, 'late' => 0, 'total' => 0 ),
				'consistency' => array( 'score' => null, 'submitted_days' => 0, 'expected_days' => 0 ),
				'quality'     => array( 'score' => null, 'issue_updates' => 0, 'total_updates' => 0 ),
			),
		);

		if ( $range_end < $month_start ) {
			return $result; // شهر مستقبلي بالكامل: لا بيانات بعد
		}

		$tasks_table   = ET_Database::table( 'weekly_tasks' );
		$updates_table = ET_Database::table( 'daily_updates' );

		// ------- 1) إنجاز المهام الأسبوعية في وقتها -------
		$day_offset = array( 'sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4 );
		$tasks = $wpdb->get_results( $wpdb->prepare(
			"SELECT status, completed_at, week_start_date, task_day FROM {$tasks_table} WHERE employee_id = %d AND week_start_date BETWEEN %s AND %s",
			$employee_id,
			date( 'Y-m-d', strtotime( $month_start . ' -7 days' ) ),
			$month_end
		) );

		$on_time = 0; $late = 0;
		foreach ( $tasks as $t ) {
			$offset = isset( $day_offset[ $t->task_day ] ) ? $day_offset[ $t->task_day ] : 4; // بدون يوم محدد = تُحسب على نهاية الأسبوع (الخميس)
			$due    = date( 'Y-m-d', strtotime( $t->week_start_date . " +{$offset} days" ) );
			if ( $due < $month_start || $due > $month_end || $due > $today ) continue; // خارج الشهر أو لم يحن موعدها بعد
			$completed_on_time = ( $t->status === 'completed' && $t->completed_at && substr( $t->completed_at, 0, 10 ) <= $due );
			if ( $completed_on_time ) $on_time++; else $late++;
		}
		$total_due  = $on_time + $late;
		$task_score = $total_due > 0 ? round( ( $on_time / $total_due ) * 100 ) : null;

		// ------- 2) الانتظام في إرسال التحديث اليومي (أيام العمل الأحد-الخميس) -------
		$expected_days = 0;
		$cursor = $month_start;
		while ( $cursor <= $range_end ) {
			$dow = (int) date( 'w', strtotime( $cursor ) ); // 0=أحد ... 6=سبت
			if ( $dow !== 5 && $dow !== 6 ) $expected_days++;
			$cursor = date( 'Y-m-d', strtotime( $cursor . ' +1 day' ) );
		}
		$submitted_days = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(DISTINCT update_date) FROM {$updates_table} WHERE employee_id = %d AND update_date BETWEEN %s AND %s",
			$employee_id, $month_start, $range_end
		) );
		$consistency_score = $expected_days > 0 ? min( 100, round( ( $submitted_days / $expected_days ) * 100 ) ) : null;

		// ------- 3) قلة المشاكل/طلبات المساعدة المتكررة -------
		$total_updates = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$updates_table} WHERE employee_id = %d AND update_date BETWEEN %s AND %s",
			$employee_id, $month_start, $range_end
		) );
		$issue_updates = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$updates_table} WHERE employee_id = %d AND update_date BETWEEN %s AND %s AND (has_problem = 1 OR assistance_required = 1)",
			$employee_id, $month_start, $range_end
		) );
		$quality_score = $total_updates > 0 ? round( 100 * ( 1 - min( 1, $issue_updates / $total_updates ) ) ) : null;

		// ------- الدمج المرجّح: أي معيار بلا بيانات كافية يُستبعد وتُعاد توزيع وزنه على البقية بدل معاقبة الموظف على نقص بيانات -------
		$components = array(
			array( $task_score, self::WEIGHT_TASKS ),
			array( $consistency_score, self::WEIGHT_CONSISTENCY ),
			array( $quality_score, self::WEIGHT_QUALITY ),
		);
		$weight_sum = 0; $score_sum = 0;
		foreach ( $components as $c ) {
			list( $val, $w ) = $c;
			if ( $val !== null ) { $weight_sum += $w; $score_sum += $val * $w; }
		}
		$overall = $weight_sum > 0 ? (int) round( $score_sum / $weight_sum ) : null;
		$level   = self::level_info( $overall );

		$result['overall_score'] = $overall;
		$result['level']         = $level['label'];
		$result['level_color']   = $level['color'];
		$result['breakdown']     = array(
			'tasks'       => array( 'score' => $task_score, 'on_time' => $on_time, 'late' => $late, 'total' => $total_due ),
			'consistency' => array( 'score' => $consistency_score, 'submitted_days' => $submitted_days, 'expected_days' => $expected_days ),
			'quality'     => array( 'score' => $quality_score, 'issue_updates' => $issue_updates, 'total_updates' => $total_updates ),
		);
		return $result;
	}

	/** يحسب مستوى أداء كل الموظفين النشطين لشهر مُحدد، مرتبة من الأعلى للأدنى (تُستخدم في تبويب الإدارة) */
	public static function calculate_all( $year, $month ) {
		global $wpdb;
		$employees_table = ET_Database::table( 'employees' );
		$rows = $wpdb->get_results( "SELECT id, name FROM {$employees_table} WHERE status = 'active' ORDER BY name ASC" );

		$out = array();
		foreach ( $rows as $r ) {
			$perf = self::calculate( $r->id, $year, $month );
			$perf['employee_name'] = $r->name;
			$out[] = $perf;
		}

		usort( $out, function ( $a, $b ) {
			if ( $a['overall_score'] === null && $b['overall_score'] === null ) return 0;
			if ( $a['overall_score'] === null ) return 1;
			if ( $b['overall_score'] === null ) return -1;
			return $b['overall_score'] <=> $a['overall_score'];
		} );

		return $out;
	}

	private static function level_info( $score ) {
		if ( $score === null ) return array( 'label' => 'لا توجد بيانات كافية بعد', 'color' => 'gray' );
		if ( $score >= 85 )   return array( 'label' => 'مستوى عالٍ', 'color' => 'green' );
		if ( $score >= 60 )   return array( 'label' => 'مستوى متوسط', 'color' => 'orange' );
		return array( 'label' => 'مستوى منخفض', 'color' => 'red' );
	}
}

/* =========================================================================
   7.1) ET_Checklist — قائمة إنجاز فرعية داخل كل مهمة (بنود صح/خطأ منفصلة عن نسبة الإنجاز العامة)
   ========================================================================= */
class ET_Checklist {

	public static function add( $task_id, $text ) {
		global $wpdb;
		$table = ET_Database::table( 'task_checklist' );
		$wpdb->insert( $table, array(
			'task_id' => (int) $task_id, 'text' => $text, 'done' => 0, 'created_at' => current_time( 'mysql' ),
		) );
		return (int) $wpdb->insert_id;
	}

	public static function toggle( $item_id, $done ) {
		global $wpdb;
		$table = ET_Database::table( 'task_checklist' );
		$wpdb->update( $table, array( 'done' => $done ? 1 : 0 ), array( 'id' => (int) $item_id ) );
	}

	public static function delete( $item_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_checklist' );
		$wpdb->delete( $table, array( 'id' => (int) $item_id ) );
	}

	public static function for_task( $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_checklist' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE task_id = %d ORDER BY id ASC", (int) $task_id ) );
	}

	public static function for_tasks( $task_ids ) {
		global $wpdb;
		$task_ids = array_filter( array_map( 'intval', (array) $task_ids ) );
		if ( empty( $task_ids ) ) return array();
		$table        = ET_Database::table( 'task_checklist' );
		$placeholders = implode( ',', array_fill( 0, count( $task_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE task_id IN ({$placeholders}) ORDER BY id ASC", $task_ids ) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->task_id ][] = $r; }
		return $out;
	}

	public static function item_belongs_to_task( $item_id, $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_checklist' );
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE id = %d AND task_id = %d", (int) $item_id, (int) $task_id ) );
	}
}

/* =========================================================================
   7.2) ET_TaskAttachments — مرفقات مستقلة على مستوى المهمة نفسها (اسم + رابط)، منفصلة عن مرفقات التحديث اليومي
   ========================================================================= */
class ET_TaskAttachments {

	public static function add( $task_id, $name, $url ) {
		global $wpdb;
		$table = ET_Database::table( 'task_attachments' );
		$wpdb->insert( $table, array(
			'task_id' => (int) $task_id, 'name' => $name, 'url' => $url, 'created_at' => current_time( 'mysql' ),
		) );
		return (int) $wpdb->insert_id;
	}

	public static function delete( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_attachments' );
		$wpdb->delete( $table, array( 'id' => (int) $id ) );
	}

	public static function for_task( $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'task_attachments' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE task_id = %d ORDER BY id ASC", (int) $task_id ) );
	}

	public static function for_tasks( $task_ids ) {
		global $wpdb;
		$task_ids = array_filter( array_map( 'intval', (array) $task_ids ) );
		if ( empty( $task_ids ) ) return array();
		$table        = ET_Database::table( 'task_attachments' );
		$placeholders = implode( ',', array_fill( 0, count( $task_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE task_id IN ({$placeholders}) ORDER BY id ASC", $task_ids ) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->task_id ][] = $r; }
		return $out;
	}
}

/* =========================================================================
   7.3) ET_HelpRequests — طلب مساعدة موجّه لزميل محدد (نوع المساعدة + رسالة + حالة انتظار/تم الحل)،
   بدل مجرد Checkbox عام "أحتاج مساعدة". ينشئ إشعارًا فوريًا للزميل المستهدف.
   ========================================================================= */
class ET_HelpRequests {

	const TYPES = array( 'review' => 'مراجعة', 'technical' => 'مشكلة تقنية', 'data' => 'بيانات ناقصة', 'other' => 'أخرى', 'handoff' => 'تسليم/تحويل الدور' );

	/** ينشئ طلب مساعدة (أو تسليم/تحويل دور، عبر $help_type = 'handoff') موجّهًا لزميل محدد بمهمة مشتركة —
	 *  يُنبّه الزميل المستهدف بقناتين معًا: إشعار داخلي فوري (🔔 بالتطبيق) وبريد إلكتروني إن كان له بريد مسجّل،
	 *  حتى يصله التنبيه حتى لو لم يفتح التطبيق فورًا. */
	/** @param array|null $attachment اختياري: array('url' => ..., 'name' => ...) — ملف عمل فعلي يرفعه المُرسِل
	 *  ويصل مباشرة مع الطلب/التحويل للزميل المستهدف (رفع حقيقي من الجهاز، وليس رابطًا يُكتب يدويًا). */
	public static function create( $task_id, $from_employee_id, $to_employee_id, $help_type, $message, $attachment = null ) {
		global $wpdb;
		$table = ET_Database::table( 'help_requests' );
		$help_type = in_array( $help_type, array_keys( self::TYPES ), true ) ? $help_type : 'other';
		$wpdb->insert( $table, array(
			'task_id'          => (int) $task_id,
			'from_employee_id' => (int) $from_employee_id,
			'to_employee_id'   => (int) $to_employee_id,
			'help_type'        => $help_type,
			'message'          => $message,
			'attachment_url'   => ! empty( $attachment['url'] ) ? $attachment['url'] : null,
			'attachment_name'  => ! empty( $attachment['name'] ) ? $attachment['name'] : null,
			'status'           => 'pending',
			'created_at'       => current_time( 'mysql' ),
		) );
		$id = (int) $wpdb->insert_id;

		$from_name   = ET_Employees::get( $from_employee_id );
		$to_employee = ET_Employees::get( $to_employee_id );
		$task        = ET_WeeklyTasks::get( $task_id );
		$is_handoff  = ( $help_type === 'handoff' );
		$has_file    = ! empty( $attachment['url'] ) && ! empty( $attachment['name'] );

		$notif_text = $is_handoff
			? ( ( $from_name ? $from_name->name : 'زميل' ) . ' أنجز جزءه وحوّل لك الدور بمهمة "' . ( $task ? $task->title : '' ) . '"' . ( $message ? ( ': ' . $message ) : '' ) )
			: ( ( $from_name ? $from_name->name : 'زميل' ) . ' طلب مساعدتك بمهمة "' . ( $task ? $task->title : '' ) . '" (' . self::TYPES[ $help_type ] . ')' . ( $message ? ( ': ' . $message ) : '' ) );
		if ( $has_file ) {
			$notif_text .= "\n📎 " . $attachment['name'] . ': ' . $attachment['url'];
		}

		ET_Notifications::create_for_employee( $to_employee_id, $notif_text );

		if ( $to_employee && ! empty( $to_employee->email ) && is_email( $to_employee->email ) ) {
			$subject = $is_handoff ? 'تحويل دور بمهمة مشتركة' : 'طلب مساعدة بمهمة';
			ET_EmailNotify::send( $to_employee->email, $subject, $notif_text, false );
		}

		// المرفق يُسجَّل أيضًا كمرفق عادي على مستوى المهمة، حتى يظهر لكل من يفتح بطاقة المهمة (وليس فقط
		// الزميل المستهدف بالطلب)، تمامًا كأي مرفق آخر يُضاف يدويًا من "📎 المرفقات".
		if ( $has_file ) {
			ET_TaskAttachments::add( $task_id, $attachment['name'], $attachment['url'] );
		}

		ET_AuditLog::log( ( $from_name ? $from_name->name : 'موظف' ) . ( $is_handoff ? ' حوّل جزءه بمهمة "' : ' طلب مساعدة بمهمة "' ) . ( $task ? $task->title : '' ) . '"' );

		return $id;
	}

	public static function resolve( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'help_requests' );
		$wpdb->update( $table, array( 'status' => 'resolved', 'resolved_at' => current_time( 'mysql' ) ), array( 'id' => (int) $id ) );
	}

	public static function get( $id ) {
		global $wpdb;
		$table = ET_Database::table( 'help_requests' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) );
	}

	public static function pending_for_task( $task_id ) {
		global $wpdb;
		$table = ET_Database::table( 'help_requests' );
		$emp   = ET_Database::table( 'employees' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT h.*, ef.name AS from_name, et.name AS to_name FROM {$table} h
			 LEFT JOIN {$emp} ef ON ef.id = h.from_employee_id LEFT JOIN {$emp} et ON et.id = h.to_employee_id
			 WHERE h.task_id = %d AND h.status = 'pending' ORDER BY h.id DESC",
			(int) $task_id
		) );
	}

	public static function pending_for_tasks( $task_ids ) {
		global $wpdb;
		$task_ids = array_filter( array_map( 'intval', (array) $task_ids ) );
		if ( empty( $task_ids ) ) return array();
		$table        = ET_Database::table( 'help_requests' );
		$emp          = ET_Database::table( 'employees' );
		$placeholders = implode( ',', array_fill( 0, count( $task_ids ), '%d' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT h.*, ef.name AS from_name, et.name AS to_name FROM {$table} h
			 LEFT JOIN {$emp} ef ON ef.id = h.from_employee_id LEFT JOIN {$emp} et ON et.id = h.to_employee_id
			 WHERE h.task_id IN ({$placeholders}) AND h.status = 'pending' ORDER BY h.id DESC",
			$task_ids
		) );
		$out = array();
		foreach ( $rows as $r ) { $out[ (int) $r->task_id ][] = $r; }
		return $out;
	}

	/** كل طلبات المساعدة الموجّهة لموظف معيّن وما زالت معلّقة — تُستخدم لتنبيهه بواجهته */
	public static function pending_for_recipient( $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'help_requests' );
		$emp   = ET_Database::table( 'employees' );
		$tasks = ET_Database::table( 'weekly_tasks' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT h.*, ef.name AS from_name, t.title AS task_title FROM {$table} h
			 LEFT JOIN {$emp} ef ON ef.id = h.from_employee_id LEFT JOIN {$tasks} t ON t.id = h.task_id
			 WHERE h.to_employee_id = %d AND h.status = 'pending' ORDER BY h.id DESC",
			(int) $employee_id
		) );
	}
}

/* =========================================================================
   7.4) ET_Notifications — مركز إشعارات داخلي حقيقي (جرس + عداد غير مقروء)، منفصل عن قنوات
   الإيميل/واتساب الخارجية — يظهر داخل واجهة الموظف والإدارة مباشرة.
   ========================================================================= */
class ET_Notifications {

	public static function create_for_employee( $employee_id, $message ) {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		$wpdb->insert( $table, array(
			'target_employee_id' => (int) $employee_id, 'target_admin' => 0,
			'message' => $message, 'is_read' => 0, 'created_at' => current_time( 'mysql' ),
		) );
	}

	public static function create_for_admin( $message ) {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		$wpdb->insert( $table, array(
			'target_employee_id' => null, 'target_admin' => 1,
			'message' => $message, 'is_read' => 0, 'created_at' => current_time( 'mysql' ),
		) );
	}

	public static function for_employee( $employee_id, $limit = 30 ) {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE target_employee_id = %d ORDER BY id DESC LIMIT %d", (int) $employee_id, (int) $limit
		) );
	}

	public static function for_admin( $limit = 30 ) {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE target_admin = 1 ORDER BY id DESC LIMIT %d", (int) $limit ) );
	}

	public static function unread_count_for_employee( $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE target_employee_id = %d AND is_read = 0", (int) $employee_id ) );
	}

	public static function unread_count_for_admin() {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE target_admin = 1 AND is_read = 0" );
	}

	public static function mark_all_read_for_employee( $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		$wpdb->update( $table, array( 'is_read' => 1 ), array( 'target_employee_id' => (int) $employee_id ) );
	}

	public static function mark_all_read_for_admin() {
		global $wpdb;
		$table = ET_Database::table( 'notifications' );
		$wpdb->update( $table, array( 'is_read' => 1 ), array( 'target_admin' => 1 ) );
	}
}

/* =========================================================================
   7.45) ET_AuditLog — سجل تدقيق عام منفصل عن Timeline المهمة الواحدة، يوثّق كل حدث مهم بالنظام
   (إنشاء مهمة، طلب مساعدة، اعتماد نهائي...) بصف زمني موحّد لكل النظام
   ========================================================================= */
class ET_AuditLog {

	public static function log( $message ) {
		global $wpdb;
		$table = ET_Database::table( 'audit_log' );
		$wpdb->insert( $table, array( 'message' => $message, 'created_at' => current_time( 'mysql' ) ) );
	}

	public static function recent( $limit = 100 ) {
		global $wpdb;
		$table = ET_Database::table( 'audit_log' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", (int) $limit ) );
	}
}

/* =========================================================================
   7.5) ET_Export — تصدير التحديثات والمشاكل إلى ملف CSV يفتح مباشرة في Excel
   ========================================================================= */
class ET_Export {

	/** يبني ملف CSV للتحديثات اليومية حسب الفلاتر ويرسله للتنزيل (ينهي التنفيذ) */
	public static function updates_csv( $args = array() ) {
		$rows = ET_Updates::query_all( $args );

		self::stream(
			'التحديثات-اليومية-' . current_time( 'Y-m-d' ) . '.csv',
			array( 'التاريخ', 'الموظف', 'القسم', 'الإنجازات', 'المهام الحالية', 'يوجد مشكلة', 'وصف المشكلة', 'أولوية المشكلة', 'تأثير المشكلة', 'يحتاج مساعدة', 'وصف المساعدة', 'خطة الغد', 'وقت الإرسال' ),
			$rows,
			function ( $row ) {
				return array(
					$row->update_date,
					$row->employee_name,
					$row->department_name,
					$row->achievements,
					$row->current_tasks,
					! empty( $row->has_problem ) ? 'نعم' : 'لا',
					$row->problem_description,
					$row->problem_priority ? ET_Problems::priority_label( $row->problem_priority ) : '',
					$row->problem_impact,
					! empty( $row->assistance_required ) ? 'نعم' : 'لا',
					$row->assistance_description,
					$row->tomorrow_plan,
					$row->created_at,
				);
			}
		);
	}

	/** يبني ملف CSV للمشاكل حسب الفلاتر ويرسله للتنزيل (ينهي التنفيذ) */
	public static function problems_csv( $args = array() ) {
		$rows = ET_Problems::query_all( $args );

		self::stream(
			'المشاكل-' . current_time( 'Y-m-d' ) . '.csv',
			array( 'العنوان', 'الموظف', 'القسم', 'الوصف', 'الأولوية', 'التأثير', 'الحالة', 'المسؤول', 'الحل', 'تاريخ الإنشاء', 'تاريخ الحل' ),
			$rows,
			function ( $row ) {
				return array(
					$row->title,
					$row->employee_name,
					$row->department_name,
					$row->description,
					ET_Problems::priority_label( $row->priority ),
					$row->impact,
					ET_Problems::status_label( $row->status ),
					$row->assigned_to,
					$row->solution,
					$row->created_at,
					$row->resolved_at,
				);
			}
		);
	}

	/** يبني ملف CSV لتقرير أداء المهام ضمن نطاق تاريخ محدد (وموظف واحد اختياريًا) ويرسله للتنزيل (ينهي التنفيذ) */
	public static function weekly_task_report_csv( $date_from, $date_to, $employee_id = 0 ) {
		$rows = ET_WeeklyTasks::employee_stats_for_range( $date_from, $date_to, $employee_id );

		self::stream(
			'تقرير-المهام-' . $date_from . '_إلى_' . $date_to . '.csv',
			array( 'الموظف', 'المهام المسندة', 'المنجزة', 'متأخرة (تاريخ الاستحقاق)', 'متأخرة (يوم العمل المحدد)', 'نسبة الإنجاز' ),
			$rows,
			function ( $row ) {
				return array(
					$row['name'],
					$row['assigned'],
					$row['completed'],
					$row['delayed_due'],
					$row['delayed_day'],
					$row['completion_percent'] . '%',
				);
			}
		);
	}

	/** يبني ملف CSV لتقرير الحضور والانصراف المُجمّع ضمن نطاق تاريخ ويرسله للتنزيل (ينهي التنفيذ) */
	public static function attendance_csv( $rows, $date_from, $date_to ) {
		self::stream(
			'تقرير-الحضور-' . $date_from . '_إلى_' . $date_to . '.csv',
			array( 'الموظف', 'القسم', 'أيام الحضور', 'أيام التأخير', 'أيام الغياب', 'أيام الإجازة', 'أيام الإجازة المرضية', 'أيام الاستئذان', 'إجمالي دقائق التأخير', 'إجمالي ساعات العمل' ),
			$rows,
			function ( $row ) {
				return array(
					$row['employee_name'],
					$row['department_name'],
					$row['present'],
					$row['late'],
					$row['absent'],
					$row['leave'],
					$row['sick'],
					$row['permission'],
					$row['late_minutes'],
					ET_Attendance::format_worked( $row['worked_minutes'] ),
				);
			}
		);
	}

	/** يطبع رؤوس التنزيل ثم محتوى CSV مع BOM حتى يقرأ إكسل النص العربي بشكل صحيح، وينهي التنفيذ */
	private static function stream( $filename, $headers, $rows, $row_mapper ) {
		if ( ob_get_length() ) ob_end_clean();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: public' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM
		fputcsv( $out, $headers );
		foreach ( $rows as $row ) {
			fputcsv( $out, $row_mapper( $row ) );
		}
		fclose( $out );
		exit;
	}
}

/* =========================================================================
   7.6) ET_LeaveCalc — حساب أيام العمل الفعلية (استثناء الجمعة والسبت) — Function مركزية
   واحدة يستخدمها كل نظام "الإجازات والاستئذانات" حتى لا يُدخل الموظف عدد الأيام يدويًا أبدًا.
   ========================================================================= */
class ET_LeaveCalc {

	/** هل هذا التاريخ (Y-m-d) يقع ضمن عطلة نهاية الأسبوع (الجمعة/السبت)؟ */
	public static function is_weekend( $date_str ) {
		$dow = (int) date( 'N', strtotime( $date_str ) ); // الاثنين=1 ... الأحد=7
		return $dow === 5 || $dow === 6; // الجمعة=5، السبت=6
	}

	/**
	 * عدد أيام العمل الفعلية بين تاريخين (شاملين للطرفين) مع استثناء كل جمعة وسبت تقع بينهما.
	 * مثال: الخميس → الأحد = 2 (الخميس + الأحد، بعد استثناء الجمعة والسبت).
	 *
	 * @return int|WP_Error
	 */
	public static function working_days( $start_date, $end_date ) {
		$start_ts = strtotime( (string) $start_date );
		$end_ts   = strtotime( (string) $end_date );
		if ( ! $start_ts || ! $end_ts ) {
			return new WP_Error( 'et_leave_bad_dates', __( 'التواريخ المُدخلة غير صحيحة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( $end_ts < $start_ts ) {
			return new WP_Error( 'et_leave_bad_range', __( 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$count   = 0;
		$cursor  = $start_ts;
		$guard   = 0; // شبكة أمان ضد حلقة لا نهائية بمدخل خاطئ
		while ( $cursor <= $end_ts && $guard < 3660 ) {
			if ( ! self::is_weekend( date( 'Y-m-d', $cursor ) ) ) {
				$count++;
			}
			$cursor = strtotime( '+1 day', $cursor );
			$guard++;
		}
		return $count;
	}

	/** عدد الأيام التقويمية (بدون استثناء) بين تاريخين شاملين للطرفين — تُستخدم للإجازة المرضية */
	public static function calendar_days( $start_date, $end_date ) {
		$start_ts = strtotime( (string) $start_date );
		$end_ts   = strtotime( (string) $end_date );
		if ( ! $start_ts || ! $end_ts ) {
			return new WP_Error( 'et_leave_bad_dates', __( 'التواريخ المُدخلة غير صحيحة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( $end_ts < $start_ts ) {
			return new WP_Error( 'et_leave_bad_range', __( 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		return (int) round( ( $end_ts - $start_ts ) / DAY_IN_SECONDS ) + 1;
	}
}

/* =========================================================================
   7.7) ET_LeaveBalances — رصيد الإجازة السنوية لكل موظف (تراكم شهري تلقائي)
   ========================================================================= */
class ET_LeaveBalances {

	public static function table() {
		return ET_Database::table( 'leave_balances' );
	}

	/** يعيد صف رصيد الموظف، وينشئه تلقائيًا عند أول استخدام (تاريخ استحقاق = تاريخ إضافة الموظف) */
	public static function get_or_create( $employee_id ) {
		global $wpdb;
		$table = self::table();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE employee_id = %d", $employee_id ) );
		if ( $row ) return $row;

		$employee = ET_Employees::get( $employee_id );
		$start    = $employee && ! empty( $employee->created_at ) ? date( 'Y-m-d', strtotime( $employee->created_at ) ) : current_time( 'Y-m-d' );

		$wpdb->insert( $table, array(
			'employee_id'            => (int) $employee_id,
			'accrual_start_date'     => $start,
			'manual_adjustment_days' => 0,
			'created_at'             => current_time( 'mysql' ),
			'updated_at'             => current_time( 'mysql' ),
		) );

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE employee_id = %d", $employee_id ) );
	}

	/** تعديل تاريخ بداية الاستحقاق و/أو تعديل يدوي (+/-) على الرصيد من الإدارة */
	public static function set( $employee_id, $accrual_start_date = null, $manual_adjustment_days = null ) {
		global $wpdb;
		self::get_or_create( $employee_id );
		$table  = self::table();
		$fields = array( 'updated_at' => current_time( 'mysql' ) );
		if ( $accrual_start_date !== null && $accrual_start_date !== '' ) {
			$fields['accrual_start_date'] = date( 'Y-m-d', strtotime( $accrual_start_date ) );
		}
		if ( $manual_adjustment_days !== null && $manual_adjustment_days !== '' ) {
			$fields['manual_adjustment_days'] = (float) $manual_adjustment_days;
		}
		$wpdb->update( $table, $fields, array( 'employee_id' => (int) $employee_id ) );
		return self::get_or_create( $employee_id );
	}

	/** مجموع أيام الإجازة السنوية "الموافق عليها" فقط (قبل الموافقة لا يُخصم شيء) */
	public static function used_days( $employee_id ) {
		global $wpdb;
		$table = ET_Database::table( 'leave_requests' );
		$sum = $wpdb->get_var( $wpdb->prepare(
			"SELECT COALESCE(SUM(days_count),0) FROM {$table} WHERE employee_id = %d AND status = 'approved'", $employee_id
		) );
		return (float) $sum;
	}

	/**
	 * يحسب رصيد الموظف الكامل بناءً على تاريخ استحقاقه ومعدل التراكم الشهري (من الإعدادات،
	 * غير ثابت داخل الكود) — القيم الافتراضية 21 يومًا أساسيًا / 2.5 يوم شهريًا قابلة للتغيير
	 * من الإدارة مستقبلًا دون أي تعديل برمجي.
	 */
	public static function compute( $employee_id ) {
		$balance_row = self::get_or_create( $employee_id );
		$settings    = ET_Settings::get();
		$annual_base = (float) ( $settings['leave_annual_base_days'] ?? 21 );
		$monthly     = (float) ( $settings['leave_monthly_accrual'] ?? 2.5 );

		$start_ts = strtotime( $balance_row->accrual_start_date );
		$now_ts   = current_time( 'timestamp' );

		$months_elapsed = 0;
		if ( $start_ts && $now_ts > $start_ts ) {
			$start_dt = new DateTime( date( 'Y-m-d', $start_ts ) );
			$now_dt   = new DateTime( date( 'Y-m-d', $now_ts ) );
			$diff     = $start_dt->diff( $now_dt );
			$months_elapsed = ( $diff->y * 12 ) + $diff->m;
			// يُحسب الشهر الجاري كمكتمل بمجرد بدء يوم الاستحقاق فيه (نفس يوم/بعد يوم الشهر التالي)
			if ( $diff->d > 0 ) $months_elapsed++;
		}

		// الرصيد الأساسي (21 يومًا افتراضيًا) متاح للموظف بالكامل منذ اليوم الأول — لا يحتاج لإكمال سنة
		// كاملة حتى يصل له تدريجيًا. التراكم الشهري (2.5 يوم افتراضيًا) يُضاف فوق هذا الأساس مع كل شهر
		// يمر بعد تاريخ الاستحقاق، فيستمر الرصيد بالزيادة بلا سقف كلما طالت مدة خدمة الموظف.
		$earned  = round( $annual_base + ( $months_elapsed * $monthly ), 2 );
		$manual  = (float) $balance_row->manual_adjustment_days;
		$used    = self::used_days( $employee_id );
		$total_entitled = round( $earned + $manual, 2 );
		$remaining      = round( $total_entitled - $used, 2 );

		return array(
			'employee_id'          => (int) $employee_id,
			'annual_base_days'     => $annual_base,
			'monthly_accrual'      => $monthly,
			'accrual_start_date'   => $balance_row->accrual_start_date,
			'months_elapsed'       => $months_elapsed,
			'earned_to_date'       => $earned,
			'manual_adjustment'    => $manual,
			'total_entitled'       => $total_entitled,
			'used_days'            => $used,
			'remaining_days'       => $remaining,
		);
	}
}

/* =========================================================================
   7.8) ET_LeaveRequests — طلبات الإجازة السنوية
   ========================================================================= */
class ET_LeaveRequests {

	public static function table() {
		return ET_Database::table( 'leave_requests' );
	}

	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	/** إنشاء طلب إجازة سنوية جديد من الموظف — لا خصم من الرصيد قبل الموافقة */
	public static function create( $employee_id, $start_date, $end_date, $notes = '' ) {
		$days = ET_LeaveCalc::working_days( $start_date, $end_date );
		if ( is_wp_error( $days ) ) return $days;
		if ( $days < 1 ) {
			return new WP_Error( 'et_leave_zero_days', __( 'الفترة المختارة لا تحتوي على أي يوم عمل فعلي (الجمعة والسبت لا تُحتسب).', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$balance = ET_LeaveBalances::compute( $employee_id );
		if ( $days > $balance['remaining_days'] ) {
			/* translators: 1: الرصيد المتبقي 2: عدد الأيام المطلوبة */
			return new WP_Error( 'et_leave_insufficient', sprintf( __( 'رصيدك المتبقي (%1$s يوم) لا يكفي لعدد أيام هذا الطلب (%2$s يوم).', 'employee-tracker' ), $balance['remaining_days'], $days ), array( 'status' => 400 ) );
		}

		return self::insert( $employee_id, $start_date, $end_date, $days, $notes, 'pending', 0, $balance['remaining_days'] );
	}

	/** تسجيل إجازة سابقة من الإدارة (قبل استخدام النظام) — تُحسب "موافق عليها" فورًا وتُخصم من الرصيد */
	public static function add_past( $employee_id, $start_date, $end_date, $notes = '' ) {
		$days = ET_LeaveCalc::working_days( $start_date, $end_date );
		if ( is_wp_error( $days ) ) return $days;
		if ( $days < 1 ) {
			return new WP_Error( 'et_leave_zero_days', __( 'الفترة المختارة لا تحتوي على أي يوم عمل فعلي (الجمعة والسبت لا تُحتسب).', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$balance = ET_LeaveBalances::compute( $employee_id );
		$id = self::insert( $employee_id, $start_date, $end_date, $days, $notes, 'approved', 1, $balance['remaining_days'] );
		if ( is_wp_error( $id ) ) return $id;
		global $wpdb;
		$wpdb->update( self::table(), array( 'decided_at' => current_time( 'mysql' ), 'admin_notes' => 'إجازة مسجلة من الإدارة' ), array( 'id' => $id ) );
		return $id;
	}

	private static function insert( $employee_id, $start_date, $end_date, $days, $notes, $status, $added_by_admin, $balance_before ) {
		global $wpdb;
		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee ) {
			return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		$wpdb->insert( self::table(), array(
			'employee_id'    => (int) $employee_id,
			'department_id'  => $employee->department_id ? (int) $employee->department_id : null,
			'start_date'     => date( 'Y-m-d', strtotime( $start_date ) ),
			'end_date'       => date( 'Y-m-d', strtotime( $end_date ) ),
			'days_count'     => $days,
			'notes'          => ET_Security::sanitize_textarea( $notes ),
			'status'         => $status,
			'balance_before' => $balance_before,
			'added_by_admin' => $added_by_admin ? 1 : 0,
			'created_at'     => current_time( 'mysql' ),
			'updated_at'     => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id;
	}

	public static function list_for_employee( $employee_id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE employee_id = %d ORDER BY created_at DESC", $employee_id ) );
	}

	public static function list_all( $status = '', $employee_id = 0 ) {
		global $wpdb;
		$table = self::table();
		$emp   = ET_Database::table( 'employees' );
		$where  = array( '1=1' );
		$params = array();
		if ( $status !== '' )      { $where[] = 'r.status = %s';      $params[] = $status; }
		if ( $employee_id > 0 )    { $where[] = 'r.employee_id = %d'; $params[] = $employee_id; }
		$sql = "SELECT r.*, e.name AS employee_name FROM {$table} r LEFT JOIN {$emp} e ON e.id = r.employee_id WHERE " . implode( ' AND ', $where ) . ' ORDER BY r.created_at DESC LIMIT 300';
		return empty( $params ) ? $wpdb->get_results( $sql ) : $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/** موافقة/رفض من الإدارة — الخصم من الرصيد يتم فقط هنا (عبر status='approved' المحسوب لحظيًا ضمن ET_LeaveBalances) */
	public static function decide( $id, $status, $admin_notes = '', $rejection_reason = '' ) {
		global $wpdb;
		$req = self::get( $id );
		if ( ! $req ) return new WP_Error( 'et_not_found', __( 'الطلب غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		if ( $req->status !== 'pending' ) {
			return new WP_Error( 'et_leave_already_decided', __( 'تم البت في هذا الطلب مسبقًا.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $status, array( 'approved', 'rejected' ), true ) ) {
			return new WP_Error( 'et_leave_bad_status', __( 'حالة غير صحيحة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		if ( $status === 'approved' ) {
			$balance = ET_LeaveBalances::compute( $req->employee_id );
			if ( (float) $req->days_count > $balance['remaining_days'] ) {
				return new WP_Error( 'et_leave_insufficient', __( 'رصيد الموظف الحالي لا يكفي للموافقة على هذا الطلب.', 'employee-tracker' ), array( 'status' => 400 ) );
			}
		}

		$wpdb->update( self::table(), array(
			'status'            => $status,
			'admin_notes'       => ET_Security::sanitize_textarea( $admin_notes ),
			'rejection_reason'  => $status === 'rejected' ? ET_Security::sanitize_textarea( $rejection_reason ) : '',
			'decided_at'        => current_time( 'mysql' ),
			'updated_at'        => current_time( 'mysql' ),
		), array( 'id' => (int) $id ) );

		return true;
	}

	/** إلغاء طلب من الموظف نفسه — بشرط أنه ما زال قيد المراجعة وأنه صاحب الطلب */
	public static function cancel( $id, $employee_id ) {
		global $wpdb;
		$req = self::get( $id );
		if ( ! $req || (int) $req->employee_id !== (int) $employee_id ) {
			return new WP_Error( 'et_not_found', __( 'الطلب غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( $req->status !== 'pending' ) {
			return new WP_Error( 'et_leave_cannot_cancel', __( 'لا يمكن إلغاء طلب تم البت فيه مسبقًا.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$wpdb->update( self::table(), array( 'status' => 'cancelled', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => (int) $id ) );
		return true;
	}
}

/* =========================================================================
   7.9) ET_SickLeaveRequests — الأعذار الطبية / الإجازات المرضية (منفصلة عن السنوية تمامًا)
   ========================================================================= */
class ET_SickLeaveRequests {

	public static function table() {
		return ET_Database::table( 'sick_leave_requests' );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE id = %d", $id ) );
	}

	public static function create( $employee_id, $start_date, $end_date, $notes = '', $attachment_url = '', $attachment_name = '' ) {
		$days = ET_LeaveCalc::calendar_days( $start_date, $end_date );
		if ( is_wp_error( $days ) ) return $days;

		global $wpdb;
		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee ) {
			return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		$wpdb->insert( self::table(), array(
			'employee_id'      => (int) $employee_id,
			'department_id'    => $employee->department_id ? (int) $employee->department_id : null,
			'start_date'       => date( 'Y-m-d', strtotime( $start_date ) ),
			'end_date'         => date( 'Y-m-d', strtotime( $end_date ) ),
			'days_count'       => $days,
			'notes'            => ET_Security::sanitize_textarea( $notes ),
			'attachment_url'   => $attachment_url ? esc_url_raw( $attachment_url ) : null,
			'attachment_name'  => $attachment_name ? sanitize_file_name( $attachment_name ) : null,
			'status'           => 'pending',
			'created_at'       => current_time( 'mysql' ),
			'updated_at'       => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id;
	}

	public static function list_for_employee( $employee_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE employee_id = %d ORDER BY created_at DESC", $employee_id ) );
	}

	public static function list_all( $status = '', $employee_id = 0 ) {
		global $wpdb;
		$emp = ET_Database::table( 'employees' );
		$where  = array( '1=1' );
		$params = array();
		if ( $status !== '' )   { $where[] = 'r.status = %s';      $params[] = $status; }
		if ( $employee_id > 0 ) { $where[] = 'r.employee_id = %d'; $params[] = $employee_id; }
		$sql = "SELECT r.*, e.name AS employee_name FROM " . self::table() . " r LEFT JOIN {$emp} e ON e.id = r.employee_id WHERE " . implode( ' AND ', $where ) . ' ORDER BY r.created_at DESC LIMIT 300';
		return empty( $params ) ? $wpdb->get_results( $sql ) : $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/** الإجازة المرضية لا تخصم من الرصيد السنوي إطلاقًا — الموافقة/الرفض هنا لا يمسّان ET_LeaveBalances مطلقًا */
	public static function decide( $id, $status, $admin_notes = '', $rejection_reason = '' ) {
		global $wpdb;
		$req = self::get( $id );
		if ( ! $req ) return new WP_Error( 'et_not_found', __( 'الطلب غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		if ( $req->status !== 'pending' ) {
			return new WP_Error( 'et_leave_already_decided', __( 'تم البت في هذا الطلب مسبقًا.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $status, array( 'approved', 'rejected' ), true ) ) {
			return new WP_Error( 'et_leave_bad_status', __( 'حالة غير صحيحة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$wpdb->update( self::table(), array(
			'status'           => $status,
			'admin_notes'      => ET_Security::sanitize_textarea( $admin_notes ),
			'rejection_reason' => $status === 'rejected' ? ET_Security::sanitize_textarea( $rejection_reason ) : '',
			'decided_at'       => current_time( 'mysql' ),
			'updated_at'       => current_time( 'mysql' ),
		), array( 'id' => (int) $id ) );
		return true;
	}
}

/* =========================================================================
   7.10) ET_PermissionRequests — الاستئذانات (تبويب مستقل تمامًا عن الإجازات)
   ========================================================================= */
class ET_PermissionRequests {

	public static function table() {
		return ET_Database::table( 'permission_requests' );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE id = %d", $id ) );
	}

	public static function create( $employee_id, $perm_date, $time_out, $time_return, $reason, $notes = '' ) {
		global $wpdb;
		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee ) {
			return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		// وقت العودة المتوقع اختياري (قد لا يعرفه الموظف مسبقًا) — التاريخ ووقت الخروج فقط إلزاميان
		if ( empty( $perm_date ) || empty( $time_out ) ) {
			return new WP_Error( 'et_permission_missing', __( 'الرجاء تعبئة التاريخ ووقت الخروج.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$wpdb->insert( self::table(), array(
			'employee_id'    => (int) $employee_id,
			'department_id'  => $employee->department_id ? (int) $employee->department_id : null,
			'perm_date'      => date( 'Y-m-d', strtotime( $perm_date ) ),
			'time_out'       => sanitize_text_field( $time_out ),
			'time_return'    => sanitize_text_field( (string) $time_return ),
			'reason'         => sanitize_text_field( $reason ),
			'notes'          => ET_Security::sanitize_textarea( $notes ),
			'status'         => 'pending',
			'created_at'     => current_time( 'mysql' ),
			'updated_at'     => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id;
	}

	public static function list_for_employee( $employee_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE employee_id = %d ORDER BY created_at DESC", $employee_id ) );
	}

	public static function list_all( $status = '', $employee_id = 0 ) {
		global $wpdb;
		$emp = ET_Database::table( 'employees' );
		$where  = array( '1=1' );
		$params = array();
		if ( $status !== '' )   { $where[] = 'r.status = %s';      $params[] = $status; }
		if ( $employee_id > 0 ) { $where[] = 'r.employee_id = %d'; $params[] = $employee_id; }
		$sql = "SELECT r.*, e.name AS employee_name FROM " . self::table() . " r LEFT JOIN {$emp} e ON e.id = r.employee_id WHERE " . implode( ' AND ', $where ) . ' ORDER BY r.created_at DESC LIMIT 300';
		return empty( $params ) ? $wpdb->get_results( $sql ) : $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/** الاستئذان لا يخصم من رصيد الإجازة السنوية إطلاقًا */
	public static function decide( $id, $status, $admin_notes = '', $rejection_reason = '' ) {
		global $wpdb;
		$req = self::get( $id );
		if ( ! $req ) return new WP_Error( 'et_not_found', __( 'الطلب غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		if ( $req->status !== 'pending' ) {
			return new WP_Error( 'et_leave_already_decided', __( 'تم البت في هذا الطلب مسبقًا.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $status, array( 'approved', 'rejected' ), true ) ) {
			return new WP_Error( 'et_leave_bad_status', __( 'حالة غير صحيحة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$wpdb->update( self::table(), array(
			'status'           => $status,
			'admin_notes'      => ET_Security::sanitize_textarea( $admin_notes ),
			'rejection_reason' => $status === 'rejected' ? ET_Security::sanitize_textarea( $rejection_reason ) : '',
			'decided_at'       => current_time( 'mysql' ),
			'updated_at'       => current_time( 'mysql' ),
		), array( 'id' => (int) $id ) );
		return true;
	}
}

/* =========================================================================
   7.11) ET_Attendance — نظام "الحضور والانصراف والتحضير"
   يقرأ فقط من نظام "الإجازات والاستئذانات" الموجود مسبقًا (ET_LeaveRequests /
   ET_SickLeaveRequests / ET_PermissionRequests) ولا يعدّل رصيد الإجازات إطلاقًا:
   لا خصم عند التأخير، ولا عند الغياب، ولا عند الاستئذان، ولا عند الإجازة المرضية.
   إدارة رصيد الإجازة السنوية تبقى حصرًا بيد ET_LeaveBalances.
   ========================================================================= */
class ET_Attendance {

	const DAY_MAP = array( 'sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6 );

	public static function table() { return ET_Database::table( 'attendance_records' ); }
	public static function audit_table() { return ET_Database::table( 'attendance_audit_logs' ); }

	/** إعدادات الدوام الحالية — كلها قابلة للتعديل من الإدارة، لا شيء ثابت (Hard-coded) */
	public static function settings() {
		$s = ET_Settings::get();
		return array(
			'morning_start' => $s['attendance_morning_start'],
			'morning_end'   => $s['attendance_morning_end'],
			'evening_start' => $s['attendance_evening_start'],
			'evening_end'   => $s['attendance_evening_end'],
			'grace_minutes' => (int) $s['attendance_grace_minutes'],
			'work_hours'    => (float) $s['attendance_work_hours'],
			'location_lat'  => $s['attendance_location_lat'] !== '' ? (float) $s['attendance_location_lat'] : null,
			'location_lng'  => $s['attendance_location_lng'] !== '' ? (float) $s['attendance_location_lng'] : null,
			'radius_meters' => (int) $s['attendance_location_radius'],
			'working_days'  => array_values( array_filter( array_map( 'trim', explode( ',', (string) $s['attendance_working_days'] ) ) ) ),
		);
	}

	/**
	 * فترة الدوام الفعلية المُطبَّقة على موظف مُحدد، حسب حقل "الفترة" الموجود أصلاً بجدول الموظفين
	 * (shift: morning/evening/both) — دون أي حقل جديد. موظف "كلا الفترتين" يُعامَل كدوام متواصل
	 * يبدأ من بداية الفترة الصباحية وينتهي بنهاية الفترة المسائية (حضور/انصراف واحد يغطي اليوم كاملاً).
	 *
	 * كما تُطبَّق أوقات دوام مخصصة اختيارية لكل موظف (att_*_override) إن وُجدت — لأن بعض الموظفين
	 * يبدؤون فترتهم الساعة 8 وآخرون الساعة 9 مثلًا. إن تُرك الحقل فارغًا يُستخدم الإعداد العام كما هو.
	 */
	public static function schedule_for_employee( $employee ) {
		$settings = self::settings();
		$shift = ( $employee && ! empty( $employee->shift ) ) ? $employee->shift : 'both';

		$morning_start = ( $employee && ! empty( $employee->att_morning_start_override ) ) ? $employee->att_morning_start_override : $settings['morning_start'];
		$morning_end   = ( $employee && ! empty( $employee->att_morning_end_override ) )   ? $employee->att_morning_end_override   : $settings['morning_end'];
		$evening_start = ( $employee && ! empty( $employee->att_evening_start_override ) ) ? $employee->att_evening_start_override : $settings['evening_start'];
		$evening_end   = ( $employee && ! empty( $employee->att_evening_end_override ) )   ? $employee->att_evening_end_override   : $settings['evening_end'];

		if ( $shift === 'morning' ) {
			return array( 'start' => $morning_start, 'end' => $morning_end );
		}
		if ( $shift === 'evening' ) {
			return array( 'start' => $evening_start, 'end' => $evening_end );
		}
		return array( 'start' => $morning_start, 'end' => $evening_end );
	}

	public static function update_settings( $data ) {
		$new = array();
		if ( isset( $data['morning_start'] ) && $data['morning_start'] !== '' ) $new['attendance_morning_start'] = sanitize_text_field( $data['morning_start'] );
		if ( isset( $data['morning_end'] ) && $data['morning_end'] !== '' )     $new['attendance_morning_end']   = sanitize_text_field( $data['morning_end'] );
		if ( isset( $data['evening_start'] ) && $data['evening_start'] !== '' ) $new['attendance_evening_start'] = sanitize_text_field( $data['evening_start'] );
		if ( isset( $data['evening_end'] ) && $data['evening_end'] !== '' )     $new['attendance_evening_end']   = sanitize_text_field( $data['evening_end'] );
		if ( isset( $data['grace_minutes'] ) && $data['grace_minutes'] !== '' ) $new['attendance_grace_minutes'] = max( 0, (int) $data['grace_minutes'] );
		if ( isset( $data['work_hours'] ) && $data['work_hours'] !== '' )   $new['attendance_work_hours'] = max( 0, (float) $data['work_hours'] );
		if ( isset( $data['location_lat'] ) && $data['location_lat'] !== '' ) $new['attendance_location_lat'] = (string) (float) $data['location_lat'];
		if ( isset( $data['location_lng'] ) && $data['location_lng'] !== '' ) $new['attendance_location_lng'] = (string) (float) $data['location_lng'];
		if ( isset( $data['radius_meters'] ) && $data['radius_meters'] !== '' ) $new['attendance_location_radius'] = max( 1, (int) $data['radius_meters'] );
		if ( isset( $data['working_days'] ) && is_array( $data['working_days'] ) ) {
			$valid = array_keys( self::DAY_MAP );
			$new['attendance_working_days'] = implode( ',', array_values( array_intersect( $valid, $data['working_days'] ) ) );
		}
		ET_Settings::update( $new );
		return self::settings();
	}

	public static function is_working_day( $date_str ) {
		$settings = self::settings();
		$dow  = (int) date( 'w', strtotime( $date_str ) );
		$name = array_search( $dow, self::DAY_MAP, true );
		return $name && in_array( $name, $settings['working_days'], true );
	}

	/** مسافة هافرساين بالأمتار بين نقطتين جغرافيتين */
	public static function distance_meters( $lat1, $lng1, $lat2, $lng2 ) {
		$earth = 6371000;
		$d_lat = deg2rad( $lat2 - $lat1 );
		$d_lng = deg2rad( $lng2 - $lng1 );
		$a = sin( $d_lat / 2 ) * sin( $d_lat / 2 ) + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( $d_lng / 2 ) * sin( $d_lng / 2 );
		$c = 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );
		return $earth * $c;
	}

	public static function get_record( $employee_id, $date ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE employee_id=%d AND attendance_date=%s', $employee_id, $date ) );
	}

	private static function client_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	/** يتحقق Server-side من صحة الموقع المُرسل (لا يمكن التلاعب به من الواجهة) ويعيد المسافة أو WP_Error */
	private static function validate_location( $lat, $lng, $accuracy ) {
		if ( $lat === null || $lng === null || $lat === '' || $lng === '' ) {
			return new WP_Error( 'et_att_no_location', __( 'تعذّر الحصول على موقعك. تأكد من تفعيل خدمة الموقع (GPS) والسماح للمتصفح بالوصول إليه.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$lat = (float) $lat; $lng = (float) $lng;
		if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
			return new WP_Error( 'et_att_bad_location', __( 'إحداثيات الموقع غير صحيحة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$settings = self::settings();
		if ( $settings['location_lat'] === null || $settings['location_lng'] === null ) {
			return new WP_Error( 'et_att_no_settings', __( 'لم تُحدَّد الإدارة موقع المعهد بعد، يرجى مراجعة إعدادات الدوام.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$accuracy = ( $accuracy !== null && $accuracy !== '' ) ? (float) $accuracy : null;
		if ( $accuracy !== null && $accuracy > 300 ) {
			return new WP_Error( 'et_att_low_accuracy', __( 'دقة تحديد موقعك منخفضة جدًا حاليًا. حاول مجددًا في مكان مفتوح، أو انتظر قليلًا حتى يتحسن استقبال GPS.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$distance = self::distance_meters( $settings['location_lat'], $settings['location_lng'], $lat, $lng );
		if ( $distance > $settings['radius_meters'] ) {
			return new WP_Error(
				'et_att_out_of_range',
				sprintf(
					/* translators: 1: المسافة الفعلية بالمتر 2: الحد المسموح بالمتر */
					__( 'لا يمكن تسجيل الحضور لأنك خارج نطاق المعهد. موقعك يبعد %1$s مترًا عن المعهد، والحد المسموح %2$s مترًا.', 'employee-tracker' ),
					(int) round( $distance ), (int) $settings['radius_meters']
				),
				array( 'status' => 403, 'distance' => (int) round( $distance ), 'radius' => $settings['radius_meters'] )
			);
		}
		return $distance;
	}

	/** تسجيل حضور — كل التحقق يتم في السيرفر (النطاق، التكرار، الوقت) ولا يمكن تجاوزه من الواجهة */
	public static function check_in( $employee_id, $lat, $lng, $accuracy ) {
		global $wpdb;
		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee ) return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );

		$today    = current_time( 'Y-m-d' );
		$existing = self::get_record( $employee_id, $today );
		if ( $existing && ! empty( $existing->check_in_time ) ) {
			return new WP_Error( 'et_att_already_checked_in', __( 'لقد سجّلت حضورك بالفعل اليوم.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$distance = self::validate_location( $lat, $lng, $accuracy );
		if ( is_wp_error( $distance ) ) return $distance;

		$settings = self::settings();
		$schedule = self::schedule_for_employee( $employee );
		$now_ts   = current_time( 'timestamp' );
		$start_ts = strtotime( $today . ' ' . $schedule['start'] );
		$grace_ts = $start_ts + ( $settings['grace_minutes'] * MINUTE_IN_SECONDS );

		$status       = 'present';
		$late_minutes = 0;
		if ( $now_ts > $grace_ts ) {
			$status       = 'late';
			$late_minutes = max( 0, (int) round( ( $now_ts - $start_ts ) / 60 ) );
		}

		$fields = array(
			'employee_id'       => (int) $employee_id,
			'attendance_date'   => $today,
			'check_in_time'     => current_time( 'mysql' ),
			'check_in_lat'      => (float) $lat,
			'check_in_lng'      => (float) $lng,
			'check_in_accuracy' => ( $accuracy !== null && $accuracy !== '' ) ? (float) $accuracy : null,
			'check_in_distance' => round( $distance, 2 ),
			'check_in_ip'       => self::client_ip(),
			'status'            => $status,
			'late_minutes'      => $late_minutes,
			'source'            => 'gps',
			'is_manual'         => 0,
			'updated_at'        => current_time( 'mysql' ),
		);

		if ( $existing ) {
			$wpdb->update( self::table(), $fields, array( 'id' => $existing->id ) );
		} else {
			$fields['created_at'] = current_time( 'mysql' );
			$wpdb->insert( self::table(), $fields );
		}

		ET_AuditLog::log( sprintf( '%s سجّل حضوره الساعة %s (%s)', $employee->name, date_i18n( 'H:i', $now_ts ), self::status_label( $status ) ) );

		return self::get_record( $employee_id, $today );
	}

	public static function check_out( $employee_id, $lat, $lng, $accuracy ) {
		global $wpdb;
		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee ) return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );

		$today    = current_time( 'Y-m-d' );
		$existing = self::get_record( $employee_id, $today );
		if ( ! $existing || empty( $existing->check_in_time ) ) {
			return new WP_Error( 'et_att_no_checkin', __( 'يجب تسجيل الحضور أولًا قبل تسجيل الانصراف.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( ! empty( $existing->check_out_time ) ) {
			return new WP_Error( 'et_att_already_checked_out', __( 'لقد سجّلت انصرافك بالفعل اليوم.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$distance = self::validate_location( $lat, $lng, $accuracy );
		if ( is_wp_error( $distance ) ) return $distance;

		$now_ts         = current_time( 'timestamp' );
		$in_ts          = strtotime( $existing->check_in_time );
		$worked_minutes = max( 0, (int) round( ( $now_ts - $in_ts ) / 60 ) );

		$wpdb->update( self::table(), array(
			'check_out_time'     => current_time( 'mysql' ),
			'check_out_lat'      => (float) $lat,
			'check_out_lng'      => (float) $lng,
			'check_out_accuracy' => ( $accuracy !== null && $accuracy !== '' ) ? (float) $accuracy : null,
			'check_out_distance' => round( $distance, 2 ),
			'check_out_ip'       => self::client_ip(),
			'worked_minutes'     => $worked_minutes,
			'updated_at'         => current_time( 'mysql' ),
		), array( 'id' => $existing->id ) );

		ET_AuditLog::log( sprintf( '%s سجّل انصرافه الساعة %s', $employee->name, date_i18n( 'H:i', $now_ts ) ) );

		return self::get_record( $employee_id, $today );
	}

	/** الإجازة السنوية/المرضية/الاستئذان المعتمدة لهذا التاريخ — قراءة فقط من النظام الموجود مسبقًا */
	public static function leave_covering( $employee_id, $date ) {
		global $wpdb;
		$table = ET_Database::table( 'leave_requests' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE employee_id=%d AND status='approved' AND start_date<=%s AND end_date>=%s LIMIT 1", $employee_id, $date, $date ) );
	}
	public static function sick_covering( $employee_id, $date ) {
		global $wpdb;
		$table = ET_Database::table( 'sick_leave_requests' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE employee_id=%d AND status='approved' AND start_date<=%s AND end_date>=%s LIMIT 1", $employee_id, $date, $date ) );
	}
	public static function permission_covering( $employee_id, $date ) {
		global $wpdb;
		$table = ET_Database::table( 'permission_requests' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE employee_id=%d AND status='approved' AND perm_date=%s ORDER BY id DESC LIMIT 1", $employee_id, $date ) );
	}

	/**
	 * الحالة الكاملة للتحضير ليوم واحد لموظف واحد: تدمج سجل الحضور الفعلي مع حالات الإجازة/
	 * الاستئذان الموجودة مسبقًا (قراءة فقط) — بلا أي تعديل على رصيد الإجازات مطلقًا.
	 * الأولوية عند التعارض: مرضية ثم سنوية ثم استئذان ثم الحضور الفعلي.
	 */
	public static function day_status( $employee_id, $date ) {
		$record = self::get_record( $employee_id, $date );
		$sick   = self::sick_covering( $employee_id, $date );
		$leave  = self::leave_covering( $employee_id, $date );
		$perm   = self::permission_covering( $employee_id, $date );

		if ( $sick ) {
			$status = 'sick';
		} elseif ( $leave ) {
			$status = 'leave';
		} elseif ( $perm ) {
			$status = 'permission';
		} elseif ( $record && ! empty( $record->check_in_time ) ) {
			$status = $record->status;
		} elseif ( ! self::is_working_day( $date ) ) {
			$status = 'off';
		} else {
			$today = current_time( 'Y-m-d' );
			if ( $date < $today ) {
				$status = 'absent';
			} elseif ( $date === $today ) {
				$settings = self::settings();
				$schedule = self::schedule_for_employee( ET_Employees::get( $employee_id ) );
				$cutoff   = strtotime( $date . ' ' . $schedule['end'] ) + ( $settings['grace_minutes'] * MINUTE_IN_SECONDS );
				$status   = ( current_time( 'timestamp' ) > $cutoff ) ? 'absent' : 'not_yet';
			} else {
				$status = 'not_yet';
			}
		}

		return array(
			'employee_id'    => (int) $employee_id,
			'date'           => $date,
			'status'         => $status,
			'status_label'   => self::status_label( $status ),
			'status_color'   => self::status_color( $status ),
			'check_in'       => $record ? $record->check_in_time : null,
			'check_out'      => $record ? $record->check_out_time : null,
			'late_minutes'   => $record ? (int) $record->late_minutes : 0,
			'worked_minutes' => ( $record && $record->worked_minutes !== null ) ? (int) $record->worked_minutes : null,
			'worked_label'   => ( $record && $record->worked_minutes !== null ) ? self::format_worked( (int) $record->worked_minutes ) : '',
			'is_manual'      => $record ? (bool) $record->is_manual : false,
			'permission'     => $perm  ? array( 'time_out' => $perm->time_out, 'time_return' => $perm->time_return, 'reason' => $perm->reason ) : null,
			'leave'          => $leave ? array( 'start_date' => $leave->start_date, 'end_date' => $leave->end_date ) : null,
			'sick'           => $sick  ? array( 'start_date' => $sick->start_date, 'end_date' => $sick->end_date ) : null,
		);
	}

	public static function status_label( $status ) {
		$labels = array(
			'present'    => 'حاضر', 'late' => 'متأخر', 'absent' => 'غائب',
			'leave'      => 'إجازة', 'sick' => 'إجازة مرضية', 'permission' => 'استئذان',
			'not_yet'    => 'لم يسجل بعد', 'off' => 'عطلة',
		);
		return $labels[ $status ] ?? $status;
	}

	public static function status_color( $status ) {
		$colors = array(
			'present' => 'green', 'late' => 'orange', 'absent' => 'red',
			'leave'   => 'blue', 'sick' => 'purple', 'permission' => 'gold',
			'not_yet' => 'gray', 'off' => 'gray',
		);
		return $colors[ $status ] ?? 'gray';
	}

	public static function format_worked( $minutes ) {
		if ( $minutes === null ) return '';
		$h = intdiv( (int) $minutes, 60 ); $m = ( (int) $minutes ) % 60;
		if ( $h > 0 && $m > 0 ) return sprintf( '%d ساعة و%d دقيقة', $h, $m );
		if ( $h > 0 ) return sprintf( '%d ساعة', $h );
		return sprintf( '%d دقيقة', $m );
	}

	/** تحضير كل الموظفين النشطين ليوم مُحدد + إحصائيات اليوم — للوحة الإدارة */
	public static function day_overview( $date ) {
		$employees = ET_Employees::active_for_picker();
		$rows  = array();
		$stats = array( 'present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'sick' => 0, 'permission' => 0, 'not_yet' => 0, 'off' => 0 );
		foreach ( $employees as $e ) {
			$s = self::day_status( $e->id, $date );
			$s['employee_name']   = $e->name;
			$s['department_name'] = $e->department_name;
			if ( isset( $stats[ $s['status'] ] ) ) $stats[ $s['status'] ]++;
			$rows[] = $s;
		}
		return array( 'date' => $date, 'items' => $rows, 'stats' => $stats );
	}

	/** سجل حضور موظف واحد عبر نطاق تاريخ (للإدارة أو للموظف نفسه) */
	public static function employee_history( $employee_id, $date_from, $date_to ) {
		$start = strtotime( $date_from ); $end = strtotime( $date_to );
		if ( ! $start || ! $end || $end < $start ) {
			return new WP_Error( 'et_att_bad_range', __( 'نطاق التواريخ غير صحيح.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$rows = array(); $cursor = $start; $guard = 0;
		while ( $cursor <= $end && $guard < 400 ) {
			$rows[] = self::day_status( $employee_id, date( 'Y-m-d', $cursor ) );
			$cursor = strtotime( '+1 day', $cursor );
			$guard++;
		}
		return array_reverse( $rows );
	}

	/** تعديل يدوي من الإدارة — يُسجَّل دائمًا في سجل تدقيق مستقل، والسجل الأصلي لا يُحذف، ولا يمسّ رصيد الإجازات إطلاقًا */
	public static function manual_edit( $employee_id, $date, $new_status, $check_in, $check_out, $reason, $notes, $admin_label, $admin_user_id ) {
		global $wpdb;
		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee ) return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );

		$reason = trim( (string) $reason );
		if ( $reason === '' ) {
			return new WP_Error( 'et_att_reason_required', __( 'سبب التعديل إجباري — لا يمكن حفظ التعديل بدونه.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $new_status, array( 'present', 'late', 'absent' ), true ) ) {
			return new WP_Error( 'et_att_bad_status', __( 'حالة غير صحيحة — التعديل اليدوي يقتصر على حاضر/متأخر/غائب (الإجازات والاستئذانات تُدار من نظامها الخاص فقط).', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$before   = self::day_status( $employee_id, $date );
		$existing = self::get_record( $employee_id, $date );

		$check_in_dt  = ( $new_status !== 'absent' && $check_in )  ? date( 'Y-m-d H:i:s', strtotime( $date . ' ' . $check_in ) )  : null;
		$check_out_dt = ( $new_status !== 'absent' && $check_out ) ? date( 'Y-m-d H:i:s', strtotime( $date . ' ' . $check_out ) ) : null;

		$late_minutes = 0;
		if ( $new_status === 'late' && $check_in_dt ) {
			$schedule = self::schedule_for_employee( $employee );
			$start_ts = strtotime( $date . ' ' . $schedule['start'] );
			$late_minutes = max( 0, (int) round( ( strtotime( $check_in_dt ) - $start_ts ) / 60 ) );
		}
		$worked_minutes = null;
		if ( $check_in_dt && $check_out_dt ) {
			$worked_minutes = max( 0, (int) round( ( strtotime( $check_out_dt ) - strtotime( $check_in_dt ) ) / 60 ) );
		}

		$fields = array(
			'employee_id'     => (int) $employee_id,
			'attendance_date' => $date,
			'check_in_time'   => $check_in_dt,
			'check_out_time'  => $check_out_dt,
			'status'          => $new_status,
			'late_minutes'    => $late_minutes,
			'worked_minutes'  => $worked_minutes,
			'source'          => 'manual',
			'is_manual'       => 1,
			'updated_at'      => current_time( 'mysql' ),
		);

		if ( $existing ) {
			$wpdb->update( self::table(), $fields, array( 'id' => $existing->id ) );
		} else {
			$fields['created_at'] = current_time( 'mysql' );
			$wpdb->insert( self::table(), $fields );
		}

		// السجل الأصلي لا يُحذف أبدًا — يبقى محفوظًا كاملاً ضمن سجل التدقيق (الحالة/الأوقات السابقة إلى جانب الجديدة).
		$wpdb->insert( self::audit_table(), array(
			'employee_id'     => (int) $employee_id,
			'attendance_date' => $date,
			'old_status'      => $before['status'],
			'new_status'      => $new_status,
			'old_check_in'    => $before['check_in'],
			'new_check_in'    => $check_in_dt,
			'old_check_out'   => $before['check_out'],
			'new_check_out'   => $check_out_dt,
			'reason'          => ET_Security::sanitize_textarea( $reason ),
			'notes'           => ET_Security::sanitize_textarea( $notes ),
			'admin_label'     => sanitize_text_field( $admin_label ),
			'admin_user_id'   => (int) $admin_user_id,
			'created_at'      => current_time( 'mysql' ),
		) );

		ET_AuditLog::log( sprintf(
			'تم تعديل الحضور يدويًا بواسطة %s — الموظف: %s، التاريخ: %s، %s ← %s',
			$admin_label, $employee->name, $date, self::status_label( $before['status'] ), self::status_label( $new_status )
		) );

		return self::day_status( $employee_id, $date );
	}

	public static function audit_logs( $employee_id = 0, $date_from = '', $date_to = '' ) {
		global $wpdb;
		$table = self::audit_table();
		$emp   = ET_Database::table( 'employees' );
		$where = array( '1=1' ); $params = array();
		if ( $employee_id > 0 ) { $where[] = 'a.employee_id=%d';       $params[] = $employee_id; }
		if ( $date_from !== '' ) { $where[] = 'a.attendance_date >= %s'; $params[] = $date_from; }
		if ( $date_to !== '' )   { $where[] = 'a.attendance_date <= %s'; $params[] = $date_to; }
		$sql = "SELECT a.*, e.name AS employee_name FROM {$table} a LEFT JOIN {$emp} e ON e.id=a.employee_id WHERE " . implode( ' AND ', $where ) . ' ORDER BY a.id DESC LIMIT 300';
		return empty( $params ) ? $wpdb->get_results( $sql ) : $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/** تقرير مُجمّع لكل موظف ضمن نطاق تاريخ — قراءة فقط، لا يعدّل أي بيانات */
	public static function report_rows( $date_from, $date_to, $employee_id = 0 ) {
		$employees = $employee_id > 0 ? array_filter( array( ET_Employees::get( $employee_id ) ) ) : ET_Employees::active_for_picker();

		$rows = array();
		foreach ( $employees as $e ) {
			$history = self::employee_history( $e->id, $date_from, $date_to );
			if ( is_wp_error( $history ) ) continue;
			$agg = array( 'present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'sick' => 0, 'permission' => 0, 'worked_minutes' => 0, 'late_minutes' => 0 );
			foreach ( $history as $d ) {
				if ( isset( $agg[ $d['status'] ] ) ) $agg[ $d['status'] ]++;
				$agg['worked_minutes'] += (int) ( $d['worked_minutes'] ?? 0 );
				$agg['late_minutes']   += (int) ( $d['late_minutes'] ?? 0 );
			}
			$rows[] = array_merge( array(
				'employee_id'     => $e->id,
				'employee_name'   => $e->name,
				'department_name' => $e->department_name,
			), $agg );
		}
		return $rows;
	}
}

/* =========================================================================
   8) ET_REST_API — الواجهة العامة للموظف (بدون تسجيل دخول WordPress)
   ========================================================================= */
class ET_REST_API {

	private static $instance = null;
	const NS = 'employee-tracker/v1';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		// بعض الاستضافات (خصوصًا استضافات الأداء العالي المُستخدمة كثيرًا بالمؤسسات) تُفعّل تخزينًا مؤقتًا
		// شاملاً (Full-page / Object Cache) يشمل بالخطأ طلبات GET الموجّهة لواجهة REST الخاصة بهذه الإضافة،
		// رغم أنها بيانات حيّة يجب أن تصل فورًا لحظة تغيّرها (مثال حقيقي: الإدارة تضيف تعليقًا على تحديث
		// موظف فيظهر التعليق للإدارة نفسها فورًا، لكن طلب GET /my-updates القادم من جهاز الموظف يُخدَّم من
		// نسخة مخزَّنة قديمة بذاكرة التخزين المؤقت للاستضافة فلا يظهر التعليق الجديد له إطلاقًا رغم أن
		// قاعدة البيانات محدَّثة فعليًا). نمنع هذا صراحة بإرسال ترويسات "بلا تخزين مؤقت" على كل ردود REST
		// الخاصة بهذه الإضافة تحديدًا (بدون التأثير على أي تخزين مؤقت لبقية الموقع).
		add_filter( 'rest_pre_serve_request', array( $this, 'send_nocache_headers' ), 10, 4 );
	}

	/** يمنع أي تخزين مؤقت (متصفح/وسيط/إستضافة) من الاحتفاظ بردود REST الخاصة بهذه الإضافة — راجع التعليق أعلى hooks() */
	public function send_nocache_headers( $served, $result, $request, $server ) {
		if ( is_object( $request ) && method_exists( $request, 'get_route' ) && strpos( (string) $request->get_route(), '/' . self::NS ) === 0 ) {
			if ( ! headers_sent() ) {
				header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
				header( 'Pragma: no-cache' );
			}
		}
		return $served;
	}

	public function register_routes() {
		register_rest_route( self::NS, '/employees', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_employees' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/select', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'select_employee' ),
			'permission_callback' => '__return_true',
			'args'                => array( 'employee_id' => array( 'required' => true ) ),
		) );

		register_rest_route( self::NS, '/submit', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'submit_update' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/me', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_me' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/weekly-tasks', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_weekly_tasks' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/weekly-tasks/complete', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'complete_weekly_task' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/weekly-tasks/update', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'add_task_update' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/weekly-tasks/timeline', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_task_timeline' ),
			'permission_callback' => '__return_true',
		) );

		// ------- تبويب "الإدارة" في نفس صفحة الموظفين: دخول برمز سري مشترك من الإعدادات -------

		register_rest_route( self::NS, '/admin-login', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_login' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_get_weekly_tasks' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks/create', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_create_weekly_tasks' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks/status', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_set_task_status' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks/comment', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_add_task_comment' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks/timeline', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_get_task_timeline' ),
			'permission_callback' => '__return_true',
		) );

		// ------- "المهام الجماعية": إضافة/إزالة أعضاء على مهمة موجودة -------

		register_rest_route( self::NS, '/admin/weekly-tasks/add-member', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_add_task_member' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks/remove-member', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_remove_task_member' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks/transfer-member', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_transfer_task_member' ),
			'permission_callback' => '__return_true',
		) );

		// ------- لوحة القيادة الموحّدة: عدادات + "ماذا يحدث الآن" + المشاكل + Timeline موحّد لليوم -------

		register_rest_route( self::NS, '/admin/dashboard', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_get_dashboard' ),
			'permission_callback' => '__return_true',
		) );

		// ------- "خريطة المشاريع المترابطة": مشاريع تجمع عدة مهام بترتيب متسلسل -------

		register_rest_route( self::NS, '/admin/projects', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_get_projects' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/projects/create', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_create_project' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/projects/chain', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_get_project_chain' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/projects/link-task', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_link_task_to_project' ),
			'permission_callback' => '__return_true',
		) );

		// إنشاء مهمة جديدة مشتركة بين عدة موظفين مباشرة من تبويب "المشاريع"، بدل الاضطرار لإنشائها فرديًا
		// من "رفع مهام جديدة" ثم إضافة أعضاء لاحقًا واحدًا تلو الآخر.
		register_rest_route( self::NS, '/admin/projects/create-task', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_create_project_task' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/projects/unlink-task', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_unlink_task_from_project' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/my-project-chain', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_my_project_chain' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/weekly-tasks/search', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_search_weekly_tasks' ),
			'permission_callback' => '__return_true',
		) );

		// ------- تبويب "المهام المرسلة" داخل قسم الإدارة: كل التحديثات اليومية التي أرسلها الموظفون + تعليقات الإدارة عليها -------

		register_rest_route( self::NS, '/admin/updates', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_get_updates' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/updates/comment', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_add_update_comment' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/my-updates', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_my_updates' ),
			'permission_callback' => '__return_true',
		) );

		// ------- مستوى الأداء الشهري -------

		register_rest_route( self::NS, '/admin/performance', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'admin_get_performance' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/my-performance', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_my_performance' ),
			'permission_callback' => '__return_true',
		) );

		// ------- Checklist فرعي داخل كل مهمة -------
		register_rest_route( self::NS, '/weekly-tasks/checklist/add', array(
			'methods' => 'POST', 'callback' => array( $this, 'add_checklist_item' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/weekly-tasks/checklist/toggle', array(
			'methods' => 'POST', 'callback' => array( $this, 'toggle_checklist_item' ), 'permission_callback' => '__return_true',
		) );

		// ------- مرفقات مستقلة على مستوى المهمة -------
		register_rest_route( self::NS, '/weekly-tasks/attachments/add', array(
			'methods' => 'POST', 'callback' => array( $this, 'add_task_attachment' ), 'permission_callback' => '__return_true',
		) );

		// ------- طلب مساعدة موجّه لزميل محدد -------
		register_rest_route( self::NS, '/weekly-tasks/help/request', array(
			'methods' => 'POST', 'callback' => array( $this, 'request_help' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/weekly-tasks/help/resolve', array(
			'methods' => 'POST', 'callback' => array( $this, 'resolve_help' ), 'permission_callback' => '__return_true',
		) );
		// ------- تسليم/تحويل الدور: الموظف يُنهي جزءه من مهمة مشتركة ويُحوّل الدور لزميل آخر بنفس المهمة -------
		register_rest_route( self::NS, '/weekly-tasks/help/handoff', array(
			'methods' => 'POST', 'callback' => array( $this, 'handoff_task' ), 'permission_callback' => '__return_true',
		) );

		// ------- مرحلة "مراجعة واعتماد" -------
		register_rest_route( self::NS, '/admin/weekly-tasks/approve', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_approve_task' ), 'permission_callback' => '__return_true',
		) );

		// ------- مركز الإشعارات الداخلي -------
		register_rest_route( self::NS, '/notifications', array(
			'methods' => 'GET', 'callback' => array( $this, 'get_notifications' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/notifications/mark-read', array(
			'methods' => 'POST', 'callback' => array( $this, 'mark_notifications_read' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/notifications', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_get_notifications' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/notifications/mark-read', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_mark_notifications_read' ), 'permission_callback' => '__return_true',
		) );

		// ------- سجل التدقيق العام -------
		register_rest_route( self::NS, '/admin/audit-log', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_get_audit_log' ), 'permission_callback' => '__return_true',
		) );

		// ------- صفحة "الفريق" -------
		register_rest_route( self::NS, '/admin/team', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_get_team' ), 'permission_callback' => '__return_true',
		) );

		// ------- تقرير أداء المهام الأسبوعي -------
		register_rest_route( self::NS, '/admin/weekly-task-report', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_get_weekly_task_report' ), 'permission_callback' => '__return_true',
		) );

		// ------- نقطة تشغيل خارجية لفحص التذكير التلقائي (بديل عن الاعتماد على WP-Cron الداخلي) -------
		register_rest_route( self::NS, '/cron/tick', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'cron_tick' ),
			'permission_callback' => '__return_true',
		) );

		// ================= نظام "الإجازات والاستئذانات" =================

		// -- الموظف: الإجازة السنوية --
		register_rest_route( self::NS, '/leave/summary', array(
			'methods' => 'GET', 'callback' => array( $this, 'leave_get_summary' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/leave/calc', array(
			'methods' => 'GET', 'callback' => array( $this, 'leave_calc_days' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/leave/requests', array(
			'methods' => 'GET', 'callback' => array( $this, 'leave_get_requests' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/leave/requests/create', array(
			'methods' => 'POST', 'callback' => array( $this, 'leave_create_request' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/leave/requests/cancel', array(
			'methods' => 'POST', 'callback' => array( $this, 'leave_cancel_request' ), 'permission_callback' => '__return_true',
		) );

		// -- الموظف: الإجازة المرضية / العذر الطبي --
		register_rest_route( self::NS, '/sick-leave/requests', array(
			'methods' => 'GET', 'callback' => array( $this, 'sick_get_requests' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/sick-leave/requests/create', array(
			'methods' => 'POST', 'callback' => array( $this, 'sick_create_request' ), 'permission_callback' => '__return_true',
		) );

		// -- الموظف: الاستئذانات --
		register_rest_route( self::NS, '/permission/requests', array(
			'methods' => 'GET', 'callback' => array( $this, 'permission_get_requests' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/permission/requests/create', array(
			'methods' => 'POST', 'callback' => array( $this, 'permission_create_request' ), 'permission_callback' => '__return_true',
		) );

		// -- الإدارة: مراجعة/موافقة/رفض الثلاثة أنواع + إضافة إجازة سابقة + إدارة أرصدة الموظفين --
		register_rest_route( self::NS, '/admin/leave/requests', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_leave_get_requests' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/leave/requests/decide', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_leave_decide' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/leave/requests/add-past', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_leave_add_past' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/sick-leave/requests', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_sick_get_requests' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/sick-leave/requests/decide', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_sick_decide' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/permission/requests', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_permission_get_requests' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/permission/requests/decide', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_permission_decide' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/leave/balances', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_leave_get_balances' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/leave/balances/adjust', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_leave_adjust_balance' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/leave/settings', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_leave_update_settings' ), 'permission_callback' => '__return_true',
		) );

		// ================= نظام "الحضور والانصراف والتحضير" =================

		// -- الموظف --
		register_rest_route( self::NS, '/attendance/settings', array(
			'methods' => 'GET', 'callback' => array( $this, 'attendance_get_settings' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/attendance/today', array(
			'methods' => 'GET', 'callback' => array( $this, 'attendance_get_today' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/attendance/check-in', array(
			'methods' => 'POST', 'callback' => array( $this, 'attendance_check_in' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/attendance/check-out', array(
			'methods' => 'POST', 'callback' => array( $this, 'attendance_check_out' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/attendance/history', array(
			'methods' => 'GET', 'callback' => array( $this, 'attendance_get_history' ), 'permission_callback' => '__return_true',
		) );

		// -- الإدارة --
		register_rest_route( self::NS, '/admin/attendance/day', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_attendance_get_day' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/attendance/settings', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_attendance_get_settings' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/attendance/settings/update', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_attendance_update_settings' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/attendance/employee-history', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_attendance_employee_history' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/attendance/manual-edit', array(
			'methods' => 'POST', 'callback' => array( $this, 'admin_attendance_manual_edit' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/attendance/audit-logs', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_attendance_get_audit' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/attendance/report', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_attendance_get_report' ), 'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/admin/attendance/report/export', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_attendance_export_report' ), 'permission_callback' => '__return_true',
		) );
	}

	private function client_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	}

	/** GET /employees — قائمة الموظفين النشطين لصفحة "اختر اسمك" */
	public function get_employees( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'employees_' . $this->client_ip(), 60, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}
		$employees = ET_Employees::active_for_picker();
		$out = array();
		foreach ( $employees as $e ) {
			$out[] = array( 'id' => (int) $e->id, 'name' => $e->name, 'department' => $e->department_name ?: '' );
		}
		return rest_ensure_response( array( 'employees' => $out ) );
	}

	/** POST /select — اختيار الموظف اسمه: إصدار Token + حالة تحديث اليوم */
	public function select_employee( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'select_' . $this->client_ip(), 10, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$employee_id = (int) $request->get_param( 'employee_id' );
		$employee    = ET_Employees::get( $employee_id );
		if ( ! $employee || $employee->status !== 'active' ) {
			return new WP_Error( 'et_not_found', __( 'الرجاء اختيار اسم صحيح من القائمة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$code = (string) $request->get_param( 'code' );
		$real_code = (string) ( $employee->access_code ?? '' );
		if ( trim( $real_code ) === '' ) {
			return new WP_Error( 'et_code_unset', __( 'لم يتم تحديد رمز دخول لهذا الموظف بعد، الرجاء التواصل مع الإدارة.', 'employee-tracker' ), array( 'status' => 403 ) );
		}
		if ( empty( $code ) || ! hash_equals( $real_code, $code ) ) {
			return new WP_Error( 'et_code_invalid', __( 'رمز الدخول غير صحيح.', 'employee-tracker' ), array( 'status' => 403 ) );
		}

		$token   = ET_Security::issue_employee_token( $employee->id );
		// 'manual' فقط: تحديث أُنشئ تلقائيًا لمجرد تعليم مهمة "منجزة" (source='task_auto') لا يجب أن
		// يُظهر للموظف بنموذج التحديث اليدوي نفسه شارة "تم الإرسال اليوم" أو يمنعه من الكتابة يدويًا —
		// فالخياران (يدوي / تعليم مهمة) مستقلان تمامًا من ناحية نموذج التحديث اليدوي، حتى لو احتُسب
		// كلاهما معًا كـ"تحديث لليوم" لأغراض التذكيرات والتقارير والسلسلة (راجع ET_Updates::create).
		$today   = ET_Updates::get_today_update( $employee->id, null, 'manual' );
		$settings = ET_Settings::get();

		return rest_ensure_response( array(
			'token'              => $token,
			'employee'           => array( 'id' => (int) $employee->id, 'name' => $employee->name ),
			'already_submitted'  => (bool) $today && empty( $settings['allow_multiple_updates'] ),
			'can_edit'           => $today ? ET_Updates::can_edit( $today ) : false,
			'gamification'       => ! empty( $settings['show_gamification'] ) ? array(
				'streak'          => ET_Updates::current_streak( $employee->id ),
				'month_days'      => ET_Updates::committed_days_this_month( $employee->id ),
				'month_updates'   => ET_Updates::achievements_count_this_month( $employee->id ),
			) : null,
		) );
	}

	/** GET /me — بطاقات لوحة الموظف البسيطة (يتطلب Token) */
	public function get_me( WP_REST_Request $request ) {
		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		global $wpdb;
		$problems_table = ET_Database::table( 'problems' );

		$open = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$problems_table} WHERE employee_id = %d AND status NOT IN ('resolved','closed')", $employee_id
		) );
		$resolved = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$problems_table} WHERE employee_id = %d AND status IN ('resolved','closed')", $employee_id
		) );

		return rest_ensure_response( array(
			'achievements_month' => ET_Updates::achievements_count_this_month( $employee_id ),
			'open_problems'      => $open,
			'resolved_problems'  => $resolved,
			'committed_days'     => ET_Updates::committed_days_this_month( $employee_id ),
			'streak'             => ET_Updates::current_streak( $employee_id ),
		) );
	}

	/** GET /weekly-tasks — مهام الموظف الأسبوعية (الأسبوع الحالي + مهام سابقة غير منجزة)، يتطلب Token */
	public function get_weekly_tasks( WP_REST_Request $request ) {
		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$data = ET_WeeklyTasks::get_for_employee( $employee_id );

		$all_ids       = array_merge( wp_list_pluck( $data['current'], 'id' ), wp_list_pluck( $data['previous_pending'], 'id' ) );
		$comments      = ET_TaskComments::for_tasks( $all_ids );
		$latest_update = ET_TaskUpdates::latest_for_tasks( $all_ids );
		$members_map   = ET_TaskMembers::for_tasks( $all_ids );
		$checklist_map = ET_Checklist::for_tasks( $all_ids );
		$attach_map    = ET_TaskAttachments::for_tasks( $all_ids );
		$help_map      = ET_HelpRequests::pending_for_tasks( $all_ids );
		$project_titles = ET_Projects::titles_map( array_merge( wp_list_pluck( $data['current'], 'project_id' ), wp_list_pluck( $data['previous_pending'], 'project_id' ) ) );

		$map = function ( $t ) use ( $comments, $latest_update, $members_map, $employee_id, $project_titles, $checklist_map, $attach_map, $help_map ) {
			$latest  = $latest_update[ (int) $t->id ] ?? null;
			$members = $members_map[ (int) $t->id ] ?? array();
			return array(
				'id'                => (int) $t->id,
				'title'             => $t->title,
				'description'       => $t->description,
				'status'            => $t->status,
				'week_start'        => $t->week_start_date,
				'task_day'          => $t->task_day ?: '',
				'day_label'         => ET_WeeklyTasks::day_label( $t->task_day ),
				'priority'          => $t->priority ?: 'medium',
				'priority_label'    => ET_WeeklyTasks::priority_label( $t->priority ?: 'medium' ),
				'progress_percent'  => (int) $t->progress_percent,
				'is_team_task'      => count( $members ) > 1,
				'due_date'          => $t->due_date ?: null,
				'urgency'           => ET_WeeklyTasks::urgency_badge( $t->due_date, $t->status ),
				'project'           => ! empty( $t->project_id ) ? array( 'id' => (int) $t->project_id, 'title' => $project_titles[ (int) $t->project_id ] ?? '' ) : null,
				'members'           => array_map( function ( $m ) use ( $employee_id ) {
					return array(
						'employee_id'      => (int) $m->employee_id,
						'name'             => $m->employee_name ?: '—',
						'role_label'       => $m->role_label,
						'is_primary'       => $m->role_label === 'المسؤول الرئيسي',
						'progress_percent' => (int) $m->progress_percent,
						'is_you'           => (int) $m->employee_id === (int) $employee_id,
					);
				}, $members ),
				'checklist'         => array_map( function ( $c ) {
					return array( 'id' => (int) $c->id, 'text' => $c->text, 'done' => (bool) $c->done );
				}, $checklist_map[ (int) $t->id ] ?? array() ),
				'attachments'       => array_map( function ( $a ) {
					return array( 'id' => (int) $a->id, 'name' => $a->name, 'url' => $a->url );
				}, $attach_map[ (int) $t->id ] ?? array() ),
				'pending_help'      => array_map( function ( $h ) {
					return array( 'id' => (int) $h->id, 'from_name' => $h->from_name, 'to_name' => $h->to_name, 'help_type' => $h->help_type, 'message' => $h->message );
				}, $help_map[ (int) $t->id ] ?? array() ),
				'latest_update'     => $latest ? array(
					'current_work'        => $latest->current_work,
					'work_status'         => $latest->work_status,
					'work_status_label'   => ET_TaskUpdates::work_status_label( $latest->work_status ),
					'has_problem'         => (bool) $latest->has_problem,
					'problem_description' => $latest->problem_description,
					'needs_help'          => (bool) $latest->needs_help,
					'help_description'    => $latest->help_description,
					'date'                => mysql2date( 'Y-m-d H:i', $latest->created_at ),
				) : null,
				'comments'          => array_map( function ( $c ) {
					return array( 'author' => $c->author, 'message' => $c->message, 'date' => mysql2date( 'Y-m-d H:i', $c->created_at ) );
				}, $comments[ (int) $t->id ] ?? array() ),
			);
		};

		return rest_ensure_response( array(
			'week_start'        => $data['week_start'],
			'current'           => array_map( $map, $data['current'] ),
			'previous_pending'  => array_map( $map, $data['previous_pending'] ),
		) );
	}

	/** POST /weekly-tasks/complete — الموظف يعلّم مهمته منجزة/غير منجزة، يتطلب Token */
	public function complete_weekly_task( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'wtask_' . $this->client_ip(), 60, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$task_id   = (int) $request->get_param( 'task_id' );
		$completed = $request->get_param( 'completed' );
		$completed = ( $completed === '1' || $completed === 1 || $completed === true );

		$result = ET_WeeklyTasks::set_completed( $task_id, $employee_id, $completed );
		if ( is_wp_error( $result ) ) return $result;

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** يجهّز صف تحديث واحد للعرض في Timeline (تُستخدم من جهة الموظف والإدارة معًا) */
	private function format_task_update_for_display( $u ) {
		return array(
			'progress_percent'     => (int) $u->progress_percent,
			'work_status'          => $u->work_status,
			'work_status_label'    => ET_TaskUpdates::work_status_label( $u->work_status ),
			'achievements'         => $u->achievements,
			'current_work'         => $u->current_work,
			'has_problem'          => (bool) $u->has_problem,
			'problem_description'  => $u->problem_description,
			'needs_help'           => (bool) $u->needs_help,
			'help_description'     => $u->help_description,
			'date'                 => mysql2date( 'Y-m-d H:i', $u->created_at ),
		);
	}

	/** POST /weekly-tasks/update — الموظف يرفع تحديثًا على مهمة مُحدَّدة (نسبة إنجاز + حالة عمل داخلية + منجز
	 *  + عمل حالي + مشكلة/مساعدة)، بدل تغيير الحالة فقط. عند وصول النسبة لـ100% تُكمَل المهمة تلقائيًا.
	 *  يتطلب Token وملكية المهمة. */
	public function add_task_update( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'ttaskupd_' . $this->client_ip(), 60, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$task_id = (int) $request->get_param( 'task_id' );
		$task    = ET_WeeklyTasks::get( $task_id );
		if ( ! $task || ! ET_TaskMembers::is_member( $task_id, $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$progress = $request->get_param( 'progress_percent' );
		if ( $progress === null || $progress === '' ) {
			return new WP_Error( 'et_invalid_progress', __( 'حدّد نسبة الإنجاز أولاً.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$data = array(
			'progress_percent'    => (int) $progress,
			'work_status'         => sanitize_text_field( (string) $request->get_param( 'work_status' ) ),
			'achievements'        => ET_Security::sanitize_textarea( $request->get_param( 'achievements' ) ),
			'current_work'        => ET_Security::sanitize_textarea( $request->get_param( 'current_work' ) ),
			'has_problem'         => (bool) $request->get_param( 'has_problem' ),
			'problem_description' => ET_Security::sanitize_textarea( $request->get_param( 'problem_description' ) ),
			'needs_help'          => (bool) $request->get_param( 'needs_help' ),
			'help_description'    => ET_Security::sanitize_textarea( $request->get_param( 'help_description' ) ),
		);

		ET_TaskUpdates::add( $task_id, $employee_id, $data );

		// إشعار داخلي فوري للإدارة — نفس السبب المذكور في submit_update(): تحديث المهمة قد يحمل
		// "⚠️ مشكلة" أو "🆘 يحتاج مساعدة" ولم يكن أي شيء يُنبّه الإدارة بمركز الإشعارات الداخلي بهذا إطلاقًا.
		if ( $data['has_problem'] || $data['needs_help'] ) {
			$emp = ET_Employees::get( $employee_id );
			$emp_name = $emp ? $emp->name : 'موظف';
			$notif = $data['has_problem'] && $data['needs_help']
				? ( '⚠️🆘 ' . $emp_name . ' سجّل مشكلة وطلب مساعدة بمهمة "' . $task->title . '"' )
				: ( $data['has_problem']
					? ( '⚠️ ' . $emp_name . ' سجّل مشكلة بمهمة "' . $task->title . '"' )
					: ( '🆘 ' . $emp_name . ' يحتاج مساعدة بمهمة "' . $task->title . '"' ) );
			ET_Notifications::create_for_admin( $notif );
		}

		$refreshed = ET_WeeklyTasks::get( $task_id );

		return rest_ensure_response( array(
			'success'          => true,
			'status'           => $refreshed->status,
			'progress_percent' => (int) $refreshed->progress_percent,
		) );
	}

	/** GET /weekly-tasks/timeline — سجل كل تحديثات مهمة يشارك فيها الموظف نفسه (كعضو بالفريق)، يتطلب Token وعضوية */
	public function get_task_timeline( WP_REST_Request $request ) {
		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$task_id = (int) $request->get_param( 'task_id' );
		$task    = ET_WeeklyTasks::get( $task_id );
		if ( ! $task || ! ET_TaskMembers::is_member( $task_id, $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$updates = ET_TaskUpdates::for_task( $task_id );
		return rest_ensure_response( array( 'updates' => array_map( array( $this, 'format_task_update_for_display' ), $updates ) ) );
	}

	/* ---------------------------------------------------------------------
	   تبويب "الإدارة" — دخول برمز سري مشترك (تحدده الإدارة من الإعدادات)،
	   بدون أي علاقة بحسابات مستخدمي ووردبريس. جلسة موقّعة (HMAC) صالحة 12 ساعة.
	   --------------------------------------------------------------------- */

	/** POST /admin-login — التحقق من الرمز السري وإصدار جلسة إدارة عند النجاح */
	public function admin_login( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'admlogin_' . $this->client_ip(), 10, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$code     = (string) $request->get_param( 'code' );
		$settings = ET_Settings::get();
		$real     = (string) ( $settings['admin_access_code'] ?? '' );

		if ( trim( $real ) === '' ) {
			return new WP_Error( 'et_admin_code_unset', __( 'لم تُحدَّد الإدارة رمز الدخول بعد من صفحة الإعدادات.', 'employee-tracker' ), array( 'status' => 403 ) );
		}
		if ( empty( $code ) || ! hash_equals( $real, $code ) ) {
			return new WP_Error( 'et_admin_code_invalid', __( 'الرمز السري غير صحيح.', 'employee-tracker' ), array( 'status' => 403 ) );
		}

		return rest_ensure_response( array( 'token' => ET_Security::issue_admin_session_token() ) );
	}

	/** GET /admin/weekly-tasks — كل مهام الأسبوع المطلوب (الافتراضي: الحالي) لكل الموظفين، مع تعليقات المتابعة */
	public function admin_get_weekly_tasks( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$week  = sanitize_text_field( (string) $request->get_param( 'week_start' ) );
		$tasks = ET_WeeklyTasks::for_week( $week );

		$ids           = wp_list_pluck( $tasks, 'id' );
		$comments      = ET_TaskComments::for_tasks( $ids );
		$latest_update = ET_TaskUpdates::latest_for_tasks( $ids );
		$members_map   = ET_TaskMembers::for_tasks( $ids );
		$checklist_map = ET_Checklist::for_tasks( $ids );
		$attach_map    = ET_TaskAttachments::for_tasks( $ids );
		$help_map      = ET_HelpRequests::pending_for_tasks( $ids );
		$project_titles = ET_Projects::titles_map( wp_list_pluck( $tasks, 'project_id' ) );

		$out = array_map( function ( $t ) use ( $comments, $latest_update, $members_map, $project_titles, $checklist_map, $attach_map, $help_map ) {
			$latest  = $latest_update[ (int) $t->id ] ?? null;
			$members = $members_map[ (int) $t->id ] ?? array();
			return array(
				'id'                => (int) $t->id,
				'employee_id'       => (int) $t->employee_id,
				'employee_name'     => $t->employee_name ?: '—',
				'title'             => $t->title,
				'description'       => $t->description,
				'status'            => $t->status,
				'week_start'        => $t->week_start_date,
				'task_day'          => $t->task_day ?: '',
				'day_label'         => ET_WeeklyTasks::day_label( $t->task_day ),
				'priority'          => $t->priority ?: 'medium',
				'priority_label'    => ET_WeeklyTasks::priority_label( $t->priority ?: 'medium' ),
				'progress_percent'  => (int) $t->progress_percent,
				'is_team_task'      => count( $members ) > 1,
				'due_date'          => $t->due_date ?: null,
				'urgency'           => ET_WeeklyTasks::urgency_badge( $t->due_date, $t->status ),
				'project'           => ! empty( $t->project_id ) ? array( 'id' => (int) $t->project_id, 'title' => $project_titles[ (int) $t->project_id ] ?? '' ) : null,
				'members'           => array_map( function ( $m ) {
					return array(
						'employee_id'      => (int) $m->employee_id,
						'name'             => $m->employee_name ?: '—',
						'role_label'       => $m->role_label,
						'is_primary'       => $m->role_label === 'المسؤول الرئيسي',
						'progress_percent' => (int) $m->progress_percent,
					);
				}, $members ),
				'checklist'         => array_map( function ( $c ) {
					return array( 'id' => (int) $c->id, 'text' => $c->text, 'done' => (bool) $c->done );
				}, $checklist_map[ (int) $t->id ] ?? array() ),
				'attachments'       => array_map( function ( $a ) {
					return array( 'id' => (int) $a->id, 'name' => $a->name, 'url' => $a->url );
				}, $attach_map[ (int) $t->id ] ?? array() ),
				'pending_help'      => array_map( function ( $h ) {
					return array( 'id' => (int) $h->id, 'from_name' => $h->from_name, 'to_name' => $h->to_name, 'help_type' => $h->help_type, 'message' => $h->message );
				}, $help_map[ (int) $t->id ] ?? array() ),
				'latest_update'     => $latest ? array(
					'current_work'        => $latest->current_work,
					'work_status'         => $latest->work_status,
					'work_status_label'   => ET_TaskUpdates::work_status_label( $latest->work_status ),
					'has_problem'         => (bool) $latest->has_problem,
					'problem_description' => $latest->problem_description,
					'needs_help'          => (bool) $latest->needs_help,
					'help_description'    => $latest->help_description,
					'date'                => mysql2date( 'Y-m-d H:i', $latest->created_at ),
				) : null,
				'comments'          => array_map( function ( $c ) {
					return array( 'author' => $c->author, 'message' => $c->message, 'date' => mysql2date( 'Y-m-d H:i', $c->created_at ) );
				}, $comments[ (int) $t->id ] ?? array() ),
			);
		}, $tasks );

		return rest_ensure_response( array(
			'week_start' => $week ?: ET_WeeklyTasks::current_week_start(),
			'tasks'      => $out,
		) );
	}

	/** POST /admin/weekly-tasks/create — الإدارة ترفع مهامًا جديدة لموظف من تبويب الإدارة، مع إشعار بريدي اختياري */
	public function admin_create_weekly_tasks( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		if ( ! ET_Security::rate_limit_ok( 'admcreate_' . $this->client_ip(), 30, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$employee_id = (int) $request->get_param( 'employee_id' );
		$week_start  = sanitize_text_field( (string) $request->get_param( 'week_start_date' ) );
		$items       = $request->get_param( 'tasks' ); // مصفوفة { title, task_day, priority }
		$notify      = (string) $request->get_param( 'notify_employee' ) === '1';

		$employee = $employee_id ? ET_Employees::get( $employee_id ) : null;
		if ( ! $employee ) {
			return new WP_Error( 'et_invalid_employee', __( 'الرجاء اختيار موظف صحيح.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( empty( $week_start ) ) {
			return new WP_Error( 'et_invalid_week', __( 'الرجاء تحديد بداية الأسبوع.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		// نحسم التاريخ إلى "أحد" الأسبوع الصحيح حسب توقيت الموقع، بدل الاعتماد الكامل على حساب
		// المتصفح، حتى لا تُحفظ المهمة بتاريخ لا يطابق استعلام "مهامي الأسبوعية" عند الموظف.
		$week_start = ET_WeeklyTasks::normalize_week_start( $week_start );
		if ( empty( $items ) || ! is_array( $items ) ) {
			return new WP_Error( 'et_invalid_tasks', __( 'الرجاء كتابة مهمة واحدة على الأقل.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$created = array();
		foreach ( $items as $item ) {
			$title = sanitize_text_field( trim( (string) ( $item['title'] ?? '' ) ) );
			if ( $title === '' ) continue;

			$day      = sanitize_text_field( (string) ( $item['task_day'] ?? '' ) );
			$priority = sanitize_text_field( (string) ( $item['priority'] ?? 'medium' ) );
			$due_date = sanitize_text_field( (string) ( $item['due_date'] ?? '' ) );

			ET_WeeklyTasks::create( array(
				'employee_id'     => $employee->id,
				'department_id'   => $employee->department_id,
				'week_start_date' => $week_start,
				'task_day'        => $day,
				'title'           => $title,
				'priority'        => $priority,
				'due_date'        => $due_date,
			) );

			$created[] = array( 'title' => $title, 'task_day' => $day, 'priority' => $priority );
		}

		if ( empty( $created ) ) {
			return new WP_Error( 'et_invalid_tasks', __( 'الرجاء كتابة مهمة واحدة على الأقل.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		ET_AuditLog::log( 'الإدارة أضافت ' . count( $created ) . ' مهمة جديدة لـ' . $employee->name . ' (أسبوع ' . $week_start . ')' );

		$email_diag = array( 'ok' => false );
		if ( $notify ) {
			$email_diag = et_send_weekly_tasks_notification( $employee, $created );
		}

		return rest_ensure_response( array(
			'success'     => true,
			'created'     => count( $created ),
			'email_sent'  => ! empty( $email_diag['ok'] ),
			'email_error' => $email_diag['error'] ?? null,
		) );
	}

	/** POST /admin/weekly-tasks/status — الإدارة تبدّل حالة أي مهمة (متابعة تنفيذ المهمة مع الموظف) */
	public function admin_set_task_status( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$task_id   = (int) $request->get_param( 'task_id' );
		$completed = $request->get_param( 'completed' );
		$completed = ( $completed === '1' || $completed === 1 || $completed === true );

		$result = ET_WeeklyTasks::set_status_admin( $task_id, $completed );
		if ( is_wp_error( $result ) ) return $result;

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** POST /admin/weekly-tasks/comment — الإدارة تضيف ملاحظة متابعة على مهمة، تظهر للموظف في واجهته */
	public function admin_add_task_comment( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		if ( ! ET_Security::rate_limit_ok( 'admcomment_' . $this->client_ip(), 60, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$task_id = (int) $request->get_param( 'task_id' );
		$message = ET_Security::sanitize_textarea( $request->get_param( 'message' ) );

		if ( empty( $task_id ) || ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( trim( $message ) === '' ) {
			return new WP_Error( 'et_empty_comment', __( 'اكتب نص الملاحظة أولاً.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		ET_TaskComments::add( $task_id, $message );

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** GET /admin/weekly-tasks/timeline — سجل كل تحديثات مهمة معيّنة (أي مهمة، بلا قيد ملكية)، يتطلب جلسة إدارة */
	public function admin_get_task_timeline( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$task_id = (int) $request->get_param( 'task_id' );
		if ( empty( $task_id ) || ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$updates = ET_TaskUpdates::for_task( $task_id );
		return rest_ensure_response( array( 'updates' => array_map( array( $this, 'format_task_update_for_display' ), $updates ) ) );
	}

	/** يجهّز مصفوفة عضو واحد للعرض المشترك بين استجابات إضافة/إزالة عضو المهمة */
	private function format_task_members_response( $task_id ) {
		$task    = ET_WeeklyTasks::get( $task_id );
		$members = ET_TaskMembers::for_task( $task_id );
		return array(
			'success'          => true,
			'progress_percent' => (int) $task->progress_percent,
			'status'           => $task->status,
			'members'          => array_map( function ( $m ) {
				return array(
					'employee_id'      => (int) $m->employee_id,
					'name'             => $m->employee_name ?: '—',
					'role_label'       => $m->role_label,
					'progress_percent' => (int) $m->progress_percent,
				);
			}, $members ),
		);
	}

	/** POST /admin/weekly-tasks/add-member — تضيف الإدارة موظفًا إضافيًا لمهمة موجودة فتصبح "مهمة جماعية"،
	 *  مثل "سارة انضمت للمهمة" — مع دور اختياري يوضح جزء الموظف من المهمة */
	public function admin_add_task_member( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$task_id     = (int) $request->get_param( 'task_id' );
		$employee_id = (int) $request->get_param( 'employee_id' );
		$role_label  = sanitize_text_field( (string) $request->get_param( 'role_label' ) );

		if ( ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( ! ET_Employees::get( $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		ET_TaskMembers::add_member( $task_id, $employee_id, $role_label );

		return rest_ensure_response( $this->format_task_members_response( $task_id ) );
	}

	/** POST /admin/weekly-tasks/remove-member — تزيل الإدارة عضوًا من مهمة جماعية (يبقى عضو واحد على الأقل دومًا) */
	public function admin_remove_task_member( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$task_id     = (int) $request->get_param( 'task_id' );
		$employee_id = (int) $request->get_param( 'employee_id' );

		if ( ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$result = ET_TaskMembers::remove_member( $task_id, $employee_id );
		if ( is_wp_error( $result ) ) return $result;

		return rest_ensure_response( $this->format_task_members_response( $task_id ) );
	}

	/** POST /admin/weekly-tasks/transfer-member — "نقل المسؤولية": تنقل الإدارة مسؤولية مهمة (بنسبة تقدّمها
	 *  الحالية) من موظف لآخر، مثل "أحمد حوّل جزءه لسارة" أثناء التنفيذ */
	public function admin_transfer_task_member( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$task_id          = (int) $request->get_param( 'task_id' );
		$from_employee_id = (int) $request->get_param( 'from_employee_id' );
		$to_employee_id   = (int) $request->get_param( 'to_employee_id' );
		$role_label       = sanitize_text_field( (string) $request->get_param( 'role_label' ) );

		if ( ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( ! ET_Employees::get( $to_employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'الموظف المستلم غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$result = ET_TaskMembers::transfer_member( $task_id, $from_employee_id, $to_employee_id, $role_label );
		if ( is_wp_error( $result ) ) return $result;

		return rest_ensure_response( $this->format_task_members_response( $task_id ) );
	}

	/** GET /admin/dashboard — لوحة القيادة الموحّدة: عدادات شاملة + "ماذا يحدث الآن" + المهام المتوقفة +
	 *  ملخص المشاريع + Timeline موحّد لأحداث اليوم عبر كل الموظفين والمهام معًا، بصفحة واحدة بدل تبويبات متفرقة */
	public function admin_get_dashboard( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$week  = ET_WeeklyTasks::current_week_start();
		$tasks = ET_WeeklyTasks::for_week( $week );

		$ids           = wp_list_pluck( $tasks, 'id' );
		$latest_update = ET_TaskUpdates::latest_for_tasks( $ids );
		$members_map   = ET_TaskMembers::for_tasks( $ids );

		$counts = array( 'total' => count( $tasks ), 'in_progress' => 0, 'review' => 0, 'stuck' => 0, 'waiting_admin' => 0, 'done' => 0, 'not_started' => 0 );
		$now_doing = array();
		$problems  = array();

		foreach ( $tasks as $t ) {
			$latest  = $latest_update[ (int) $t->id ] ?? null;
			$members = $members_map[ (int) $t->id ] ?? array();
			$is_done = $t->status === 'done';

			if ( $is_done ) {
				$counts['done']++;
			} elseif ( $t->status === 'review' ) {
				$counts['review']++;
			} elseif ( $latest && $latest->has_problem ) {
				$counts['stuck']++;
			} elseif ( $latest && $latest->work_status === 'waiting_admin' ) {
				$counts['waiting_admin']++;
			} elseif ( (int) $t->progress_percent > 0 ) {
				$counts['in_progress']++;
			} else {
				$counts['not_started']++;
			}

			if ( ! $is_done && (int) $t->progress_percent > 0 ) {
				foreach ( ( $members ?: array() ) as $m ) {
					if ( (int) $m->progress_percent >= 100 ) continue;
					$now_doing[] = array(
						'employee_name'    => $m->employee_name ?: '—',
						'task_title'       => $t->title,
						'progress_percent' => (int) $m->progress_percent,
						'work_status_label'=> $latest ? ET_TaskUpdates::work_status_label( $latest->work_status ) : '',
					);
				}
			}

			if ( ! $is_done && $latest && $latest->has_problem && $latest->problem_description ) {
				$problems[] = array(
					'task_id'    => (int) $t->id,
					'task_title' => $t->title,
					'employee_name' => $t->employee_name ?: '—',
					'description'   => $latest->problem_description,
				);
			}
		}

		$projects = array_map( function ( $p ) {
			return array(
				'id' => (int) $p->id, 'title' => $p->title,
				'tasks_count' => (int) $p->tasks_count, 'done_count' => (int) $p->done_count,
				'progress_percent' => (int) $p->progress_percent,
			);
		}, ET_Projects::all_with_summary() );

		$timeline = array_map( function ( $u ) {
			return array(
				'time'         => mysql2date( 'H:i', $u->created_at ),
				'employee_name'=> $u->employee_name ?: '—',
				'task_title'   => $u->task_title,
				'work_status_label' => ET_TaskUpdates::work_status_label( $u->work_status ),
				'progress_percent'  => (int) $u->progress_percent,
			);
		}, ET_TaskUpdates::for_today() );

		return rest_ensure_response( array(
			'counts'    => $counts,
			'now_doing' => $now_doing,
			'problems'  => $problems,
			'projects'  => $projects,
			'timeline'  => $timeline,
			'unread_notifications' => ET_Notifications::unread_count_for_admin(),
		) );
	}

	/** GET /admin/projects — كل المشاريع مع نسبة إنجاز إجمالية (متوسط مهامها)، يتطلب جلسة إدارة */
	public function admin_get_projects( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$projects = ET_Projects::all_with_summary();
		$out = array_map( function ( $p ) {
			return array(
				'id'               => (int) $p->id,
				'title'            => $p->title,
				'description'      => $p->description,
				'tasks_count'      => (int) $p->tasks_count,
				'done_count'       => (int) $p->done_count,
				'progress_percent' => (int) $p->progress_percent,
			);
		}, $projects );

		return rest_ensure_response( array( 'projects' => $out ) );
	}

	/** POST /admin/projects/create — تنشئ مشروعًا جديدًا فارغًا؛ المهام تُربط به لاحقًا من "🗺️ ربط مهمة" */
	public function admin_create_project( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$title = sanitize_text_field( (string) $request->get_param( 'title' ) );
		if ( trim( $title ) === '' ) {
			return new WP_Error( 'et_invalid_title', __( 'اكتب اسم المشروع أولاً.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		$description = ET_Security::sanitize_textarea( $request->get_param( 'description' ) );

		$id = ET_Projects::create( $title, $description );
		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/** GET /admin/projects/chain — سلسلة مهام مشروع بالترتيب مع حالة كل مهمة على الخريطة (مكتملة/متوقفة/معلّقة...) */
	public function admin_get_project_chain( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$project_id = (int) $request->get_param( 'project_id' );
		$project    = ET_Projects::get( $project_id );
		if ( ! $project ) {
			return new WP_Error( 'et_not_found', __( 'المشروع غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( array(
			'project' => array( 'id' => (int) $project->id, 'title' => $project->title, 'description' => $project->description ),
			'chain'   => ET_Projects::chain_for_project( $project_id ),
		) );
	}

	/** POST /admin/projects/link-task — تربط مهمة موجودة بمشروع في ترتيب مُحدَّد ضمن السلسلة */
	public function admin_link_task_to_project( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$project_id = (int) $request->get_param( 'project_id' );
		$task_id    = (int) $request->get_param( 'task_id' );
		$order      = $request->get_param( 'sequence_order' );
		$order      = ( $order === null || $order === '' ) ? null : (int) $order;

		if ( ! ET_Projects::get( $project_id ) || ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المشروع أو المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		ET_Projects::link_task( $project_id, $task_id, $order );

		return rest_ensure_response( array( 'chain' => ET_Projects::chain_for_project( $project_id ) ) );
	}

	/** POST /admin/projects/create-task — تنشئ مهمة جديدة مشتركة بين موظف أو أكثر دفعة واحدة، كل واحد بنص
	 *  "المطلوب منه" الخاص به (role_label)، وتربطها مباشرة بمشروع — بدل الاضطرار لإنشاء مهمة فردية من
	 *  "رفع مهام جديدة" ثم إضافة كل عضو إضافي لاحقًا واحدًا تلو الآخر من "متابعة المهام". */
	public function admin_create_project_task( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		if ( ! ET_Security::rate_limit_ok( 'projtaskcreate_' . $this->client_ip(), 30, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$project_id = (int) $request->get_param( 'project_id' );
		$project    = $project_id ? ET_Projects::get( $project_id ) : null;
		if ( ! $project ) {
			return new WP_Error( 'et_invalid_project', __( 'المشروع غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$title = sanitize_text_field( trim( (string) $request->get_param( 'title' ) ) );
		if ( $title === '' ) {
			return new WP_Error( 'et_invalid_title', __( 'الرجاء كتابة عنوان المهمة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$week_start = sanitize_text_field( (string) $request->get_param( 'week_start_date' ) );
		if ( empty( $week_start ) ) $week_start = ET_WeeklyTasks::current_week_start();
		$week_start = ET_WeeklyTasks::normalize_week_start( $week_start );

		$day      = sanitize_text_field( (string) $request->get_param( 'task_day' ) );
		$priority = sanitize_text_field( (string) $request->get_param( 'priority' ) );
		$due_date = sanitize_text_field( (string) $request->get_param( 'due_date' ) );

		$members = $request->get_param( 'members' ); // مصفوفة { employee_id, role_label } — عنصر واحد على الأقل
		if ( empty( $members ) || ! is_array( $members ) ) {
			return new WP_Error( 'et_invalid_members', __( 'اختر موظفًا واحدًا على الأقل.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$clean_members  = array();
		$seen_employees = array();
		foreach ( $members as $m ) {
			$emp_id = (int) ( is_array( $m ) ? ( $m['employee_id'] ?? 0 ) : 0 );
			if ( ! $emp_id || in_array( $emp_id, $seen_employees, true ) ) continue; // تجاهل التكرار
			$employee = ET_Employees::get( $emp_id );
			if ( ! $employee ) continue;
			$seen_employees[] = $emp_id;
			$clean_members[]  = array(
				'employee'   => $employee,
				'role_label' => sanitize_text_field( trim( (string) ( $m['role_label'] ?? '' ) ) ),
			);
		}
		if ( empty( $clean_members ) ) {
			return new WP_Error( 'et_invalid_members', __( 'اختر موظفًا واحدًا صحيحًا على الأقل من القائمة.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$primary = $clean_members[0];
		$task_id = ET_WeeklyTasks::create( array(
			'employee_id'     => $primary['employee']->id,
			'department_id'   => $primary['employee']->department_id,
			'week_start_date' => $week_start,
			'task_day'        => $day,
			'title'           => $title,
			'priority'        => $priority,
			'due_date'        => $due_date,
			'role_label'      => $primary['role_label'],
		) );

		for ( $i = 1, $n = count( $clean_members ); $i < $n; $i++ ) {
			ET_TaskMembers::add_member( $task_id, $clean_members[ $i ]['employee']->id, $clean_members[ $i ]['role_label'] );
		}

		ET_Projects::link_task( $project_id, $task_id );

		$names = implode( '، ', array_map( function ( $m ) { return $m['employee']->name; }, $clean_members ) );
		ET_AuditLog::log( 'الإدارة أنشأت مهمة مشتركة "' . $title . '" بمشروع "' . $project->title . '" لـ' . $names );

		return rest_ensure_response( array(
			'success' => true,
			'task_id' => $task_id,
			'chain'   => ET_Projects::chain_for_project( $project_id ),
		) );
	}

	/** POST /admin/projects/unlink-task — تفصل مهمة عن مشروعها دون حذف المهمة نفسها */
	public function admin_unlink_task_from_project( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$task_id = (int) $request->get_param( 'task_id' );
		$task    = ET_WeeklyTasks::get( $task_id );
		if ( ! $task ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		$project_id = (int) $task->project_id;

		ET_Projects::unlink_task( $task_id );

		return rest_ensure_response( array( 'chain' => $project_id ? ET_Projects::chain_for_project( $project_id ) : array() ) );
	}

	/** GET /my-project-chain — الموظف يشوف خريطة سير عمل مشروع تخص إحدى مهامه (يتحقق أنه عضو بمهمة من هذا المشروع) */
	public function get_my_project_chain( WP_REST_Request $request ) {
		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$project_id = (int) $request->get_param( 'project_id' );
		$project    = ET_Projects::get( $project_id );
		if ( ! $project ) {
			return new WP_Error( 'et_not_found', __( 'المشروع غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$chain = ET_Projects::chain_for_project( $project_id );
		$member_task_ids = array();
		foreach ( $chain as $node ) {
			if ( ET_TaskMembers::is_member( $node['id'], $employee_id ) ) $member_task_ids[] = $node['id'];
		}
		if ( empty( $member_task_ids ) ) {
			return new WP_Error( 'et_forbidden', __( 'هذا المشروع لا يخص أيًا من مهامك.', 'employee-tracker' ), array( 'status' => 403 ) );
		}

		return rest_ensure_response( array(
			'project' => array( 'id' => (int) $project->id, 'title' => $project->title ),
			'chain'   => $chain,
		) );
	}

	/** GET /admin/weekly-tasks/search — بحث سريع بعنوان المهمة (أي أسبوع)، يُستخدم بمربع "ربط مهمة" داخل تبويب المشاريع */
	public function admin_search_weekly_tasks( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$q = sanitize_text_field( (string) $request->get_param( 'q' ) );
		if ( trim( $q ) === '' ) {
			return rest_ensure_response( array( 'tasks' => array() ) );
		}

		$tasks = ET_WeeklyTasks::search_by_title( $q, 10 );
		$out = array_map( function ( $t ) {
			return array(
				'id'            => (int) $t->id,
				'title'         => $t->title,
				'employee_name' => $t->employee_name ?: '—',
				'week_start'    => $t->week_start_date,
				'in_project'    => (int) $t->project_id,
			);
		}, $tasks );

		return rest_ensure_response( array( 'tasks' => $out ) );
	}

	/* ---------------------------------------------------------------------
	   Checklist فرعي داخل كل مهمة
	   ------------------------------------------------------------------- */

	/** POST /weekly-tasks/checklist/add — يضيف بندًا لقائمة إنجاز فرعية بمهمة (عضو بالمهمة أو جلسة إدارة) */
	public function add_checklist_item( WP_REST_Request $request ) {
		$task_id = (int) $request->get_param( 'task_id' );
		$text    = ET_Security::sanitize_textarea( $request->get_param( 'text' ) );
		if ( trim( $text ) === '' ) {
			return new WP_Error( 'et_empty', __( 'اكتب نص البند أولاً.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$is_admin = ! is_wp_error( ET_Security::verify_admin_session_token( $request->get_param( 'token' ) ) );
		if ( ! $is_admin ) {
			$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
			if ( is_wp_error( $employee_id ) || ! ET_TaskMembers::is_member( $task_id, $employee_id ) ) {
				return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
			}
		}
		if ( ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		ET_Checklist::add( $task_id, $text );
		return rest_ensure_response( array( 'items' => $this->format_checklist_for_task( $task_id ) ) );
	}

	/** POST /weekly-tasks/checklist/toggle — يبدّل حالة بند صح/خطأ */
	public function toggle_checklist_item( WP_REST_Request $request ) {
		$item_id = (int) $request->get_param( 'item_id' );
		$task_id = (int) $request->get_param( 'task_id' );
		$done    = (bool) $request->get_param( 'done' );

		$is_admin = ! is_wp_error( ET_Security::verify_admin_session_token( $request->get_param( 'token' ) ) );
		if ( ! $is_admin ) {
			$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
			if ( is_wp_error( $employee_id ) || ! ET_TaskMembers::is_member( $task_id, $employee_id ) ) {
				return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
			}
		}
		if ( ! ET_Checklist::item_belongs_to_task( $item_id, $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'البند غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		ET_Checklist::toggle( $item_id, $done );
		return rest_ensure_response( array( 'items' => $this->format_checklist_for_task( $task_id ) ) );
	}

	private function format_checklist_for_task( $task_id ) {
		return array_map( function ( $c ) {
			return array( 'id' => (int) $c->id, 'text' => $c->text, 'done' => (bool) $c->done );
		}, ET_Checklist::for_task( $task_id ) );
	}

	/* ---------------------------------------------------------------------
	   مرفقات مستقلة على مستوى المهمة
	   ------------------------------------------------------------------- */

	/** POST /weekly-tasks/attachments/add — يضيف رابط مرفق باسم مخصص على المهمة نفسها */
	public function add_task_attachment( WP_REST_Request $request ) {
		$task_id = (int) $request->get_param( 'task_id' );
		$name    = sanitize_text_field( (string) $request->get_param( 'name' ) );
		$url     = esc_url_raw( (string) $request->get_param( 'url' ) );

		if ( trim( $name ) === '' || trim( $url ) === '' || ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'et_invalid', __( 'أدخل اسمًا ورابطًا صحيحًا.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		$is_admin = ! is_wp_error( ET_Security::verify_admin_session_token( $request->get_param( 'token' ) ) );
		if ( ! $is_admin ) {
			$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
			if ( is_wp_error( $employee_id ) || ! ET_TaskMembers::is_member( $task_id, $employee_id ) ) {
				return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
			}
		}
		if ( ! ET_WeeklyTasks::get( $task_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		ET_TaskAttachments::add( $task_id, $name, $url );
		$items = array_map( function ( $a ) {
			return array( 'id' => (int) $a->id, 'name' => $a->name, 'url' => $a->url );
		}, ET_TaskAttachments::for_task( $task_id ) );

		return rest_ensure_response( array( 'attachments' => $items ) );
	}

	/* ---------------------------------------------------------------------
	   طلب مساعدة موجّه لزميل محدد
	   ------------------------------------------------------------------- */

	/** POST /weekly-tasks/help/request — الموظف يطلب مساعدة زميل محدد بأي مهمة من مهامه (لا يُشترط أن يكون
	 *  الزميل عضوًا بالمهمة أصلاً — طلب المساعدة لا يُضيفه كعضو، فقط يُبلغه ويربط الطلب بالمهمة) */
	public function request_help( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'helpreq_' . $this->client_ip(), 30, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$task_id        = (int) $request->get_param( 'task_id' );
		$to_employee_id = (int) $request->get_param( 'to_employee_id' );
		$help_type      = sanitize_text_field( (string) $request->get_param( 'help_type' ) );
		$message        = ET_Security::sanitize_textarea( $request->get_param( 'message' ) );

		if ( ! ET_TaskMembers::is_member( $task_id, $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( ! ET_Employees::get( $to_employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'الزميل المطلوب مساعدته غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$attachment = $this->handle_help_attachment_upload( $request );
		if ( is_wp_error( $attachment ) ) return $attachment;

		ET_HelpRequests::create( $task_id, $employee_id, $to_employee_id, $help_type, $message, $attachment );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/** يعالج مرفقًا اختياريًا (ملف عمل حقيقي) مُرفَقًا مع طلب مساعدة أو تحويل دور — نفس آلية رفع الملفات
	 *  المستخدمة بالتحديث اليومي بالضبط (نفس مجلد الرفع الخاص بالبلجن، ونفس فحوصات النوع/الحجم). تُعيد
	 *  array('url'=>, 'name'=>) عند وجود ملف صالح، null إن لم يُرفق أي ملف (اختياري دائمًا)، أو WP_Error
	 *  عند رفض الملف (نوع غير مسموح أو حجم كبير). */
	private function handle_help_attachment_upload( WP_REST_Request $request ) {
		$files = $request->get_file_params();
		if ( empty( $files['attachment'] ) || empty( $files['attachment']['name'] ) ) {
			return null;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$file  = $files['attachment'];
		$check = ET_Security::validate_upload( $file );
		if ( is_wp_error( $check ) ) return $check;

		$overrides = array( 'test_form' => false );
		add_filter( 'upload_dir', array( $this, 'et_upload_dir' ) );
		$moved = wp_handle_upload( $file, $overrides );
		remove_filter( 'upload_dir', array( $this, 'et_upload_dir' ) );

		if ( empty( $moved['url'] ) ) {
			return new WP_Error( 'et_upload_failed', __( 'تعذر رفع الملف، حاول مجددًا.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		return array( 'url' => $this->safe_file_url( $moved['url'] ), 'name' => sanitize_file_name( $file['name'] ) );
	}

	/** POST /weekly-tasks/help/handoff — الموظف يُنهي جزءه من مهمة (يُصحّح على مهمته تلقائيًا) ويُحوّل الدور
	 *  لزميل آخر ليكمل هو باقي العمل — بدل مجرد طلب مساعدة عام يبقى فيه الاثنان يعملان بالتوازي. يعمل على
	 *  أي مهمة من مهام الموظف، سواء كانت مشتركة أصلاً أو فردية: إن لم يكن الزميل المستهدف عضوًا بالمهمة بعد،
	 *  يُضاف تلقائيًا كعضو جديد (ET_TaskMembers::add_member) ليكمل هو باقي العمل عليها. */
	public function handoff_task( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'handoff_' . $this->client_ip(), 30, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$task_id        = (int) $request->get_param( 'task_id' );
		$to_employee_id = (int) $request->get_param( 'to_employee_id' );
		$message        = ET_Security::sanitize_textarea( $request->get_param( 'message' ) );

		if ( ! ET_TaskMembers::is_member( $task_id, $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( $to_employee_id === (int) $employee_id ) {
			return new WP_Error( 'et_invalid_peer', __( 'اختر زميلاً آخر غير نفسك.', 'employee-tracker' ), array( 'status' => 400 ) );
		}
		if ( ! ET_Employees::get( $to_employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'الزميل المختار غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( ! ET_TaskMembers::is_member( $task_id, $to_employee_id ) ) {
			// الزميل ليس عضوًا بالمهمة بعد (مهمة فردية أو مشتركة مع آخرين غيره) — نضيفه تلقائيًا كعضو جديد
			// بدل رفض الطلب، حتى يتمكن من إكمال باقي العمل عليها فور التحويل.
			ET_TaskMembers::add_member( $task_id, $to_employee_id, '' );
		}

		$attachment = $this->handle_help_attachment_upload( $request );
		if ( is_wp_error( $attachment ) ) return $attachment;

		ET_WeeklyTasks::set_completed( $task_id, $employee_id, true );

		$final_message = trim( (string) $message ) !== '' ? $message : 'انتهيت من جزئي — الدور عليك الآن لإكمال باقي المهمة.';
		ET_HelpRequests::create( $task_id, $employee_id, $to_employee_id, 'handoff', $final_message, $attachment );

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** POST /weekly-tasks/help/resolve — إغلاق طلب مساعدة (من صاحب الطلب أو من استُدعي للمساعدة أو الإدارة) */
	public function resolve_help( WP_REST_Request $request ) {
		$request_id = (int) $request->get_param( 'request_id' );
		$help       = ET_HelpRequests::get( $request_id );
		if ( ! $help ) {
			return new WP_Error( 'et_not_found', __( 'طلب المساعدة غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		$is_admin = ! is_wp_error( ET_Security::verify_admin_session_token( $request->get_param( 'token' ) ) );
		if ( ! $is_admin ) {
			$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
			if ( is_wp_error( $employee_id ) || ! in_array( (int) $employee_id, array( (int) $help->from_employee_id, (int) $help->to_employee_id ), true ) ) {
				return new WP_Error( 'et_forbidden', __( 'لا يمكنك إغلاق هذا الطلب.', 'employee-tracker' ), array( 'status' => 403 ) );
			}
		}

		ET_HelpRequests::resolve( $request_id );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/* ---------------------------------------------------------------------
	   مرحلة "مراجعة واعتماد"
	   ------------------------------------------------------------------- */

	/** POST /admin/weekly-tasks/approve — اعتماد الإدارة النهائي لمهمة وصلت 100% ("مراجعة") فتصبح "مكتملة" فعليًا */
	public function admin_approve_task( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$task_id = (int) $request->get_param( 'task_id' );
		$result  = ET_WeeklyTasks::approve( $task_id );
		if ( is_wp_error( $result ) ) return $result;

		return rest_ensure_response( array( 'success' => true ) );
	}

	/* ---------------------------------------------------------------------
	   مركز الإشعارات الداخلي
	   ------------------------------------------------------------------- */

	/** GET /notifications — إشعارات الموظف الأخيرة + عدد غير المقروء */
	public function get_notifications( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$items = array_map( array( $this, 'format_notification' ), ET_Notifications::for_employee( $employee_id ) );
		return rest_ensure_response( array( 'items' => $items, 'unread' => ET_Notifications::unread_count_for_employee( $employee_id ) ) );
	}

	/** POST /notifications/mark-read — يعلّم كل إشعارات الموظف كمقروءة */
	public function mark_notifications_read( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		ET_Notifications::mark_all_read_for_employee( $employee_id );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/** GET /admin/notifications — إشعارات الإدارة الأخيرة + عدد غير المقروء */
	public function admin_get_notifications( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$items = array_map( array( $this, 'format_notification' ), ET_Notifications::for_admin() );
		return rest_ensure_response( array( 'items' => $items, 'unread' => ET_Notifications::unread_count_for_admin() ) );
	}

	/** POST /admin/notifications/mark-read — يعلّم كل إشعارات الإدارة كمقروءة */
	public function admin_mark_notifications_read( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		ET_Notifications::mark_all_read_for_admin();
		return rest_ensure_response( array( 'success' => true ) );
	}

	private function format_notification( $n ) {
		return array(
			'id'      => (int) $n->id,
			'message' => $n->message,
			'is_read' => (bool) $n->is_read,
			'date'    => mysql2date( 'Y-m-d H:i', $n->created_at ),
		);
	}

	/* ---------------------------------------------------------------------
	   سجل التدقيق العام
	   ------------------------------------------------------------------- */

	/** GET /admin/audit-log — أحدث 100 حدث موثّق عبر النظام كله (مو مهمة واحدة) */
	public function admin_get_audit_log( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$items = array_map( function ( $l ) {
			return array( 'message' => $l->message, 'date' => mysql2date( 'Y-m-d H:i', $l->created_at ) );
		}, ET_AuditLog::recent( 100 ) );

		return rest_ensure_response( array( 'items' => $items ) );
	}

	/* ---------------------------------------------------------------------
	   صفحة "الفريق"
	   ------------------------------------------------------------------- */

	/** GET /admin/team — بطاقة لكل موظف نشط: عدد مهامه الحالية النشطة، المكتملة هذا الأسبوع، ومستوى أدائه الشهري */
	public function admin_get_team( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		global $wpdb;
		$employees_table = ET_Database::table( 'employees' );
		$members_table   = ET_Database::table( 'task_members' );
		$tasks_table     = ET_Database::table( 'weekly_tasks' );
		$week            = ET_WeeklyTasks::current_week_start();

		$rows = $wpdb->get_results( "SELECT id, name FROM {$employees_table} WHERE status = 'active' ORDER BY name ASC" );

		$out = array();
		foreach ( $rows as $r ) {
			$active = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$members_table} m INNER JOIN {$tasks_table} t ON t.id = m.task_id
				 WHERE m.employee_id = %d AND t.week_start_date = %s AND t.status != 'done'",
				$r->id, $week
			) );
			$done = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$members_table} m INNER JOIN {$tasks_table} t ON t.id = m.task_id
				 WHERE m.employee_id = %d AND t.week_start_date = %s AND t.status = 'done'",
				$r->id, $week
			) );
			$perf = ET_Performance::calculate( $r->id, (int) current_time( 'Y' ), (int) current_time( 'n' ) );
			$out[] = array(
				'employee_id'      => (int) $r->id,
				'name'             => $r->name,
				'active_tasks'     => $active,
				'done_this_week'   => $done,
				'performance_score'=> $perf['overall_score'],
				'performance_level'=> $perf['level'],
				'performance_color'=> $perf['level_color'],
			);
		}

		return rest_ensure_response( array( 'team' => $out ) );
	}

	/** GET /admin/weekly-task-report — تقرير أداء المهام لكل موظف (مسندة/منجزة/متأخرة بنوعيها/نسبة
	 *  الإنجاز) ضمن نطاق تاريخ تختاره الإدارة (قد يجمع عدة أسابيع معًا)، مع إمكانية تضييقه لموظف واحد فقط. */
	public function admin_get_weekly_task_report( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$date_from = sanitize_text_field( (string) $request->get_param( 'date_from' ) );
		$date_to   = sanitize_text_field( (string) $request->get_param( 'date_to' ) );
		if ( empty( $date_from ) ) $date_from = ET_WeeklyTasks::current_week_start();
		if ( empty( $date_to ) )   $date_to   = $date_from;

		$employee_id = (int) $request->get_param( 'employee_id' );

		$items = ET_WeeklyTasks::employee_stats_for_range( $date_from, $date_to, $employee_id );

		return rest_ensure_response( array(
			'date_from' => $date_from,
			'date_to'   => $date_to,
			'items'     => $items,
		) );
	}

	/**
	 * نقطة اتصال خارجية (لا تعتمد على زيارات الموقع أو WP-Cron الداخلي) لتشغيل فحص
	 * تذكير الموظفين بالضبط بنفس منطق الجدولة التلقائية. الهدف: بعض الاستضافات تعطّل
	 * أو تُبطئ WP-Cron (لأنه أصلاً "زائف" في ووردبريس ويعتمد على زوّار الموقع)، فيمكن
	 * لأي خدمة كرون خارجية مجانية (مثل cron-job.org) أو كرون حقيقي بالاستضافة استدعاء
	 * هذا الرابط كل 15 دقيقة لضمان وصول التذكير 100% بغض النظر عن حركة الزوار.
	 * محمي برمز سرّي طويل (?key=...) وليس بصلاحيات ووردبريس، لأنه يُستدعى من خارج الموقع.
	 */
	public function cron_tick( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'cron_tick_' . $this->client_ip(), 20, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$key  = (string) $request->get_param( 'key' );
		$real = ET_Security::get_cron_secret();
		if ( empty( $key ) || ! hash_equals( $real, $key ) ) {
			return new WP_Error( 'et_forbidden', __( 'رمز غير صحيح.', 'employee-tracker' ), array( 'status' => 403 ) );
		}

		do_action( 'et_daily_reminder_cron' );

		return rest_ensure_response( array( 'ok' => true, 'ran_at' => current_time( 'mysql' ) ) );
	}

	/** يجهّز مصفوفة تحديث واحد للعرض في "المهام المرسلة" (الإدارة) أو "ردود الإدارة" (الموظف)، مع تعليقاتها */
	private function format_update_for_display( $u, $comments_map ) {
		$attachments = ! empty( $u->attachments ) ? json_decode( $u->attachments, true ) : array();
		if ( ! is_array( $attachments ) ) $attachments = array();

		return array(
			'id'             => (int) $u->id,
			'employee_id'    => (int) $u->employee_id,
			'employee_name'  => $u->employee_name ?? '',
			'department_name'=> $u->department_name ?? '',
			'update_date'    => $u->update_date,
			'created_at'     => mysql2date( 'Y-m-d H:i', $u->created_at ),
			'achievements'   => $u->achievements,
			'current_tasks'  => $u->current_tasks,
			'has_problem'    => (bool) $u->has_problem,
			'problem_description' => $u->problem_description,
			'assistance_required' => (bool) $u->assistance_required,
			'assistance_description' => $u->assistance_description,
			'tomorrow_plan'  => $u->tomorrow_plan,
			'attachments'    => array_map( function ( $a ) {
				return array( 'name' => $a['name'] ?? 'ملف', 'url' => $a['url'] ?? '' );
			}, $attachments ),
			'comments'       => array_map( function ( $c ) {
				return array( 'author' => $c->author, 'message' => $c->message, 'date' => mysql2date( 'Y-m-d H:i', $c->created_at ) );
			}, $comments_map[ (int) $u->id ] ?? array() ),
		);
	}

	/** GET /admin/updates — كل المهام/التحديثات اليومية التي أرسلها الموظفون ("المهام المرسلة")، مع تعليقات الإدارة، يتطلب جلسة إدارة */
	public function admin_get_updates( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$employee_id = (int) $request->get_param( 'employee_id' );
		$page        = max( 1, (int) $request->get_param( 'page' ) );

		$result = ET_Updates::query( array(
			'employee_id' => $employee_id,
			'per_page'    => 30,
			'page'        => $page,
		) );

		$ids      = wp_list_pluck( $result['items'], 'id' );
		$comments = ET_UpdateComments::for_updates( $ids );

		$out = array_map( function ( $u ) use ( $comments ) {
			return $this->format_update_for_display( $u, $comments );
		}, $result['items'] );

		return rest_ensure_response( array(
			'updates' => $out,
			'total'   => $result['total'],
			'pages'   => $result['pages'],
			'page'    => $page,
		) );
	}

	/** POST /admin/updates/comment — الإدارة تضيف تعليقًا على مهمة/تحديث مُرسل، يصل للموظف في واجهته */
	public function admin_add_update_comment( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		if ( ! ET_Security::rate_limit_ok( 'admupdcomment_' . $this->client_ip(), 60, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$update_id = (int) $request->get_param( 'update_id' );
		$message   = ET_Security::sanitize_textarea( $request->get_param( 'message' ) );

		if ( empty( $update_id ) || ! ET_Updates::get( $update_id ) ) {
			return new WP_Error( 'et_not_found', __( 'المهمة المرسلة غير موجودة.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		if ( trim( $message ) === '' ) {
			return new WP_Error( 'et_empty_comment', __( 'اكتب نص التعليق أولاً.', 'employee-tracker' ), array( 'status' => 400 ) );
		}

		ET_UpdateComments::add( $update_id, $message );

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** GET /my-updates — تحديثات الموظف الأخيرة مع تعليقات الإدارة عليها (تظهر في تبويب "ردود الإدارة")، يتطلب Token */
	public function get_my_updates( WP_REST_Request $request ) {
		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$result = ET_Updates::query( array( 'employee_id' => $employee_id, 'per_page' => 20, 'page' => 1 ) );

		$ids      = wp_list_pluck( $result['items'], 'id' );
		$comments = ET_UpdateComments::for_updates( $ids );

		$out = array_map( function ( $u ) use ( $comments ) {
			return $this->format_update_for_display( $u, $comments );
		}, $result['items'] );

		return rest_ensure_response( array( 'updates' => $out ) );
	}

	/** تتحقق أن (year, month) المرسلة من الطلب صالحة وترجعهما، وإلا تُرجع الشهر الحالي كافتراضي */
	private function resolved_period( WP_REST_Request $request ) {
		$year  = (int) $request->get_param( 'year' );
		$month = (int) $request->get_param( 'month' );
		if ( $year < 2000 ) $year = (int) current_time( 'Y' );
		if ( $month < 1 || $month > 12 ) $month = (int) current_time( 'n' );
		return array( $year, $month );
	}

	/** GET /admin/performance — مستوى الأداء الشهري لكل الموظفين (المهام في وقتها + الانتظام اليومي + قلة المشاكل)، يتطلب جلسة إدارة */
	public function admin_get_performance( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		list( $year, $month ) = $this->resolved_period( $request );
		$items = ET_Performance::calculate_all( $year, $month );

		return rest_ensure_response( array( 'items' => $items, 'year' => $year, 'month' => $month ) );
	}

	/** GET /my-performance — مستوى أداء الموظف نفسه لشهر مُحدد، بنفس التفاصيل التي تراها الإدارة، ليتمكن من تطوير نفسه */
	public function get_my_performance( WP_REST_Request $request ) {
		$token       = $request->get_param( 'token' );
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		list( $year, $month ) = $this->resolved_period( $request );
		$perf = ET_Performance::calculate( $employee_id, $year, $month );

		return rest_ensure_response( $perf );
	}

	/** POST /submit — إرسال التحديث اليومي (multipart/form-data يدعم المرفقات) */
	public function submit_update( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'submit_' . $this->client_ip(), 15, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}

		$token = $request->get_param( 'token' );
		// الهوية تُستخرج فقط من التوكن الموقّع — لا يُعتد بأي employee_id يُرسل يدويًا
		$employee_id = ET_Security::verify_employee_token( $token );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$data = array(
			'achievements'            => $request->get_param( 'achievements' ),
			'current_tasks'           => $request->get_param( 'current_tasks' ),
			'has_problem'             => $request->get_param( 'has_problem' ) === '1',
			'problem_description'     => $request->get_param( 'problem_description' ),
			'problem_priority'        => $request->get_param( 'problem_priority' ),
			'problem_impact'          => $request->get_param( 'problem_impact' ),
			'assistance_required'     => $request->get_param( 'assistance_required' ) === '1',
			'assistance_description'  => $request->get_param( 'assistance_description' ),
			'tomorrow_plan'           => $request->get_param( 'tomorrow_plan' ),
		);

		// معالجة المرفقات (اختياري)
		$attachments = array();
		$files = $request->get_file_params();
		if ( ! empty( $files['attachments'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$file_list = $this->normalize_files_array( $files['attachments'] );
			foreach ( $file_list as $file ) {
				if ( empty( $file['name'] ) ) continue;
				$check = ET_Security::validate_upload( $file );
				if ( is_wp_error( $check ) ) return $check;

				$overrides = array( 'test_form' => false );
				add_filter( 'upload_dir', array( $this, 'et_upload_dir' ) );
				$moved = wp_handle_upload( $file, $overrides );
				remove_filter( 'upload_dir', array( $this, 'et_upload_dir' ) );

				if ( isset( $moved['url'] ) ) {
					$attachments[] = array( 'url' => $this->safe_file_url( $moved['url'] ), 'name' => sanitize_file_name( $file['name'] ) );
				}
			}
		}
		if ( ! empty( $attachments ) ) $data['attachments'] = $attachments;

		$result = ET_Updates::create( $employee_id, $data );
		if ( is_wp_error( $result ) ) return $result;

		// إشعار فوري للإدارة (واتساب + بريد) يحتوي ملخص ما رفعه الموظف
		$employee = ET_Employees::get( $employee_id );
		if ( $employee ) {
			$department  = $employee->department_id ? ET_Departments::get( $employee->department_id ) : null;
			$dept_name   = $department ? $department->name : '—';
			$has_problem = ! empty( $data['has_problem'] );
			$needs_help  = ! empty( $data['assistance_required'] );

			// رسالة مفصّلة (نفس دالة البناء المشتركة المستخدمة أيضًا عند تعليم مهمة "منجزة" مباشرة بدل
			// كتابة تحديث يدوي — راجع ET_TaskMembers::notify_member_completed — حتى يصل البريد بنفس
			// الصيغة تمامًا في الحالتين): كاملة للبريد، ومختصرة لواتساب.
			ET_WhatsApp::notify_admin( ET_Updates::build_summary_message( $employee, $dept_name, $data, false ) );
			ET_EmailNotify::notify_admin( ET_Updates::build_summary_message( $employee, $dept_name, $data, true ) );

			// إشعار داخلي فوري (🔔 بلوحة الإدارة) عند مشكلة أو طلب مساعدة — كانت قنوات واتساب/البريد
			// وحدها من "تصل" فعليًا (وقد تفشل أو تكون غير مفعّلة أصلاً)، بينما مركز الإشعارات الداخلي
			// نفسه لم يكن يُغذَّى بأي شيء إطلاقًا مهما حصل، فيبقى فارغًا دومًا مهما طلب أحد مساعدة.
			if ( $has_problem || $needs_help ) {
				$notif = $has_problem && $needs_help
					? ( '⚠️🆘 ' . $employee->name . ' سجّل مشكلة وطلب مساعدة بتحديثه اليومي' )
					: ( $has_problem
						? ( '⚠️ ' . $employee->name . ' سجّل مشكلة بتحديثه اليومي' )
						: ( '🆘 ' . $employee->name . ' يحتاج مساعدة بتحديثه اليومي' ) );
				ET_Notifications::create_for_admin( $notif );
			}
		}

		return rest_ensure_response( array( 'success' => true, 'update_id' => $result ) );
	}

	/** تحويل مجلد الرفع إلى مجلد فرعي محمي خاص بالبلجن */
	public function et_upload_dir( $dirs ) {
		$dirs['subdir'] = '/employee-tracker' . $dirs['subdir'];
		$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
		$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];
		return $dirs;
	}

	/**
	 * يشفّر مسار رابط المرفق (Percent-Encoding) بدون المساس بالدومين، حتى يبقى الرابط
	 * صالحًا للفتح دائمًا. المشكلة الأصلية: `wp_handle_upload` يبني الرابط من اسم الملف
	 * كما هو (WordPress لا يستبدل المسافات ولا الأحرف العربية داخل sanitize_file_name)،
	 * فأي ملف باسم فيه مسافة أو عربي (شائع جدًا: "تقرير الشهر.pdf") ينتج رابطًا يحتوي
	 * مسافات/أحرف عربية خامة غير مشفّرة. هذا يفتح بشكل طبيعي مباشرة من داخل لوحة الإدارة
	 * (لأنه يوضع داخل href والمتصفح يشفّره تلقائيًا)، لكنه يصل "مكسورًا" داخل بريد نصي
	 * عادي (text/plain): برامج البريد (Gmail/Outlook..) تحوّل الروابط النصية إلى روابط
	 * قابلة للنقر تلقائيًا، وتتوقف عند أول مسافة أو حرف غير-ASCII — فيصل رابط مبتور
	 * (بدون امتداد الملف مثلاً)، فتظهر صفحة "غير موجود" عند فتحه. الحل: تشفير كل جزء من
	 * المسار (Path) بينما يبقى الدومين والمخطط (scheme) كما هما.
	 */
	private function safe_file_url( $url ) {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['path'] ) ) return $url;

		$segments = array_map( 'rawurlencode', explode( '/', $parts['path'] ) );
		$encoded_path = implode( '/', $segments );

		$scheme = ! empty( $parts['scheme'] ) ? $parts['scheme'] . '://' : '';
		$host   = ! empty( $parts['host'] ) ? $parts['host'] : '';
		$port   = ! empty( $parts['port'] ) ? ':' . $parts['port'] : '';

		return $scheme . $host . $port . $encoded_path;
	}

	private function normalize_files_array( $files ) {
		if ( ! is_array( $files['name'] ) ) return array( $files );
		$normalized = array();
		foreach ( $files['name'] as $i => $name ) {
			$normalized[] = array(
				'name'     => $files['name'][ $i ],
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);
		}
		return $normalized;
	}

	/* ===================================================================
	   نظام "الإجازات والاستئذانات" — Handlers
	   =================================================================== */

	private function fmt_leave_request( $r ) {
		return array(
			'id'                => (int) $r->id,
			'employee_id'       => (int) $r->employee_id,
			'employee_name'     => $r->employee_name ?? '',
			'start_date'        => $r->start_date,
			'end_date'          => $r->end_date,
			'days_count'        => (float) $r->days_count,
			'notes'             => $r->notes,
			'status'            => $r->status,
			'status_label'      => $this->leave_status_label( $r->status ),
			'balance_before'    => (float) $r->balance_before,
			'admin_notes'       => $r->admin_notes,
			'rejection_reason'  => $r->rejection_reason,
			'added_by_admin'    => ! empty( $r->added_by_admin ),
			'decided_at'        => $r->decided_at,
			'created_at'        => $r->created_at,
		);
	}

	private function fmt_sick_request( $r ) {
		return array(
			'id'                => (int) $r->id,
			'employee_id'       => (int) $r->employee_id,
			'employee_name'     => $r->employee_name ?? '',
			'start_date'        => $r->start_date,
			'end_date'          => $r->end_date,
			'days_count'        => (float) $r->days_count,
			'notes'             => $r->notes,
			'attachment_url'    => $r->attachment_url,
			'attachment_name'   => $r->attachment_name,
			'status'            => $r->status,
			'status_label'      => $this->leave_status_label( $r->status ),
			'admin_notes'       => $r->admin_notes,
			'rejection_reason'  => $r->rejection_reason,
			'decided_at'        => $r->decided_at,
			'created_at'        => $r->created_at,
		);
	}

	private function fmt_permission_request( $r ) {
		return array(
			'id'                => (int) $r->id,
			'employee_id'       => (int) $r->employee_id,
			'employee_name'     => $r->employee_name ?? '',
			'perm_date'         => $r->perm_date,
			'time_out'          => $r->time_out,
			'time_return'       => $r->time_return,
			'reason'            => $r->reason,
			'notes'             => $r->notes,
			'status'            => $r->status,
			'status_label'      => $this->leave_status_label( $r->status ),
			'admin_notes'       => $r->admin_notes,
			'rejection_reason'  => $r->rejection_reason,
			'decided_at'        => $r->decided_at,
			'created_at'        => $r->created_at,
		);
	}

	private function leave_status_label( $status ) {
		$labels = array(
			'pending'   => 'قيد المراجعة',
			'approved'  => 'موافق عليه',
			'rejected'  => 'مرفوض',
			'cancelled' => 'ملغي',
		);
		return $labels[ $status ] ?? $status;
	}

	/** GET /leave/summary — رصيد الإجازة السنوية للموظف الحالي (Token) */
	public function leave_get_summary( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		return rest_ensure_response( ET_LeaveBalances::compute( $employee_id ) );
	}

	/** GET /leave/calc — حساب أيام العمل الفعلية تلقائيًا (استثناء الجمعة/السبت) لفترة مُختارة، بدون إدخال يدوي */
	public function leave_calc_days( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		$days = ET_LeaveCalc::working_days( $request->get_param( 'start_date' ), $request->get_param( 'end_date' ) );
		if ( is_wp_error( $days ) ) return $days;
		return rest_ensure_response( array( 'days' => $days ) );
	}

	/** GET /leave/requests — طلبات الإجازة السنوية السابقة للموظف الحالي */
	public function leave_get_requests( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		$items = array_map( array( $this, 'fmt_leave_request' ), ET_LeaveRequests::list_for_employee( $employee_id ) );
		return rest_ensure_response( array( 'requests' => $items ) );
	}

	/** POST /leave/requests/create — تقديم طلب إجازة سنوية جديد */
	public function leave_create_request( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'leavecreate_' . $this->client_ip(), 15, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$id = ET_LeaveRequests::create(
			$employee_id,
			$request->get_param( 'start_date' ),
			$request->get_param( 'end_date' ),
			$request->get_param( 'notes' )
		);
		if ( is_wp_error( $id ) ) return $id;

		$this->leave_notify_new_request( $employee_id, 'annual', ET_LeaveRequests::get( $id ) );

		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/** POST /leave/requests/cancel — إلغاء طلب إجازة سنوية قيد المراجعة من الموظف نفسه */
	public function leave_cancel_request( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		$result = ET_LeaveRequests::cancel( (int) $request->get_param( 'id' ), $employee_id );
		if ( is_wp_error( $result ) ) return $result;
		return rest_ensure_response( array( 'success' => true ) );
	}

	/** GET /sick-leave/requests — سجل الإجازات المرضية للموظف الحالي */
	public function sick_get_requests( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		$items = array_map( array( $this, 'fmt_sick_request' ), ET_SickLeaveRequests::list_for_employee( $employee_id ) );
		return rest_ensure_response( array( 'requests' => $items ) );
	}

	/** POST /sick-leave/requests/create — تقديم إجازة مرضية (multipart لدعم إرفاق التقرير الطبي) */
	public function sick_create_request( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'sickcreate_' . $this->client_ip(), 15, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$attachment_url  = '';
		$attachment_name = '';
		$files = $request->get_file_params();
		if ( ! empty( $files['attachment'] ) && ! empty( $files['attachment']['name'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$file  = $files['attachment'];
			$check = ET_Security::validate_upload( $file );
			if ( is_wp_error( $check ) ) return $check;

			$overrides = array( 'test_form' => false );
			add_filter( 'upload_dir', array( $this, 'et_upload_dir' ) );
			$moved = wp_handle_upload( $file, $overrides );
			remove_filter( 'upload_dir', array( $this, 'et_upload_dir' ) );

			if ( isset( $moved['url'] ) ) {
				$attachment_url  = $this->safe_file_url( $moved['url'] );
				$attachment_name = sanitize_file_name( $file['name'] );
			} elseif ( isset( $moved['error'] ) ) {
				return new WP_Error( 'et_upload_failed', $moved['error'], array( 'status' => 400 ) );
			}
		}

		$id = ET_SickLeaveRequests::create(
			$employee_id,
			$request->get_param( 'start_date' ),
			$request->get_param( 'end_date' ),
			$request->get_param( 'notes' ),
			$attachment_url,
			$attachment_name
		);
		if ( is_wp_error( $id ) ) return $id;

		$this->leave_notify_new_request( $employee_id, 'sick', ET_SickLeaveRequests::get( $id ) );

		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/** GET /permission/requests — سجل طلبات الاستئذان للموظف الحالي */
	public function permission_get_requests( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		$items = array_map( array( $this, 'fmt_permission_request' ), ET_PermissionRequests::list_for_employee( $employee_id ) );
		return rest_ensure_response( array( 'requests' => $items ) );
	}

	/** POST /permission/requests/create — تقديم طلب استئذان جديد */
	public function permission_create_request( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'permcreate_' . $this->client_ip(), 15, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$id = ET_PermissionRequests::create(
			$employee_id,
			$request->get_param( 'perm_date' ),
			$request->get_param( 'time_out' ),
			$request->get_param( 'time_return' ),
			$request->get_param( 'reason' ),
			$request->get_param( 'notes' )
		);
		if ( is_wp_error( $id ) ) return $id;

		$this->leave_notify_new_request( $employee_id, 'permission', ET_PermissionRequests::get( $id ) );

		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/** إشعار داخلي + بريد فوري للإدارة عند تقديم أي طلب (إجازة سنوية/مرضية/استئذان) — نفس آلية submit_update تمامًا */
	private function leave_notify_new_request( $employee_id, $type, $row ) {
		$employee = ET_Employees::get( $employee_id );
		if ( ! $employee || ! $row ) return;

		$labels = array( 'annual' => 'طلب إجازة سنوية', 'sick' => 'طلب إجازة مرضية', 'permission' => 'طلب استئذان' );
		$label  = $labels[ $type ] ?? 'طلب';

		if ( $type === 'permission' ) {
			$period = 'بتاريخ ' . $row->perm_date . ' من ' . $row->time_out . ( ! empty( $row->time_return ) ? ( ' إلى ' . $row->time_return ) : '' );
		} else {
			$period = 'من ' . $row->start_date . ' إلى ' . $row->end_date . ' (' . $row->days_count . ' يوم)';
		}

		$message = "📥 {$label} جديد\nالموظف: {$employee->name}\n{$period}";
		if ( ! empty( $row->notes ) ) $message .= "\nملاحظات: " . $row->notes;

		ET_Notifications::create_for_admin( "📥 {$employee->name} قدّم {$label}" );
		ET_EmailNotify::notify_admin( $message, false, "إشعار: {$label} من {$employee->name}" );

		ET_AuditLog::log( "{$employee->name} قدّم {$label}" );
	}

	/** إشعار الموظف داخل النظام + بريده الشخصي (إن وُجد) عند تغيّر حالة أي طلب من طلباته */
	private function leave_notify_decision( $employee_id, $type, $status, $rejection_reason = '' ) {
		$employee = ET_Employees::get( $employee_id );
		$labels = array( 'annual' => 'طلب الإجازة السنوية', 'sick' => 'طلب الإجازة المرضية', 'permission' => 'طلب الاستئذان' );
		$label  = $labels[ $type ] ?? 'الطلب';

		if ( $status === 'approved' ) {
			$msg = "✅ تمت الموافقة على {$label}.";
		} else {
			$msg = "❌ تم رفض {$label}." . ( $rejection_reason ? ' السبب: ' . $rejection_reason : '' );
		}
		ET_Notifications::create_for_employee( $employee_id, $msg );

		if ( $employee && ! empty( $employee->email ) ) {
			ET_EmailNotify::send( $employee->email, $label . ' — ' . $this->leave_status_label( $status ), $msg );
		}
	}

	/** GET /admin/leave/requests — كل طلبات الإجازة السنوية (فلترة اختيارية بالحالة/الموظف)، يتطلب جلسة إدارة */
	public function admin_leave_get_requests( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		$items = array_map( array( $this, 'fmt_leave_request' ), ET_LeaveRequests::list_all(
			sanitize_text_field( (string) $request->get_param( 'status' ) ),
			(int) $request->get_param( 'employee_id' )
		) );
		return rest_ensure_response( array( 'requests' => $items ) );
	}

	/** POST /admin/leave/requests/decide — موافقة/رفض طلب إجازة سنوية */
	public function admin_leave_decide( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$id     = (int) $request->get_param( 'id' );
		$status = sanitize_text_field( (string) $request->get_param( 'status' ) );
		$req    = ET_LeaveRequests::get( $id );

		$result = ET_LeaveRequests::decide( $id, $status, $request->get_param( 'admin_notes' ), $request->get_param( 'rejection_reason' ) );
		if ( is_wp_error( $result ) ) return $result;

		if ( $req ) {
			$this->leave_notify_decision( $req->employee_id, 'annual', $status, $request->get_param( 'rejection_reason' ) );
			$employee = ET_Employees::get( $req->employee_id );
			ET_AuditLog::log( ( $employee ? $employee->name : '' ) . ' — طلب إجازة سنوية: ' . $this->leave_status_label( $status ) );
		}

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** POST /admin/leave/requests/add-past — تسجيل إجازة سابقة (قبل استخدام النظام) من الإدارة مباشرة */
	public function admin_leave_add_past( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$employee_id = (int) $request->get_param( 'employee_id' );
		$id = ET_LeaveRequests::add_past(
			$employee_id,
			$request->get_param( 'start_date' ),
			$request->get_param( 'end_date' ),
			$request->get_param( 'notes' )
		);
		if ( is_wp_error( $id ) ) return $id;

		$employee = ET_Employees::get( $employee_id );
		ET_AuditLog::log( ( $employee ? $employee->name : '' ) . ' — تسجيل إجازة سابقة من الإدارة' );

		return rest_ensure_response( array( 'success' => true, 'id' => $id ) );
	}

	/** GET /admin/sick-leave/requests */
	public function admin_sick_get_requests( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		$items = array_map( array( $this, 'fmt_sick_request' ), ET_SickLeaveRequests::list_all(
			sanitize_text_field( (string) $request->get_param( 'status' ) ),
			(int) $request->get_param( 'employee_id' )
		) );
		return rest_ensure_response( array( 'requests' => $items ) );
	}

	/** POST /admin/sick-leave/requests/decide */
	public function admin_sick_decide( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$id     = (int) $request->get_param( 'id' );
		$status = sanitize_text_field( (string) $request->get_param( 'status' ) );
		$req    = ET_SickLeaveRequests::get( $id );

		$result = ET_SickLeaveRequests::decide( $id, $status, $request->get_param( 'admin_notes' ), $request->get_param( 'rejection_reason' ) );
		if ( is_wp_error( $result ) ) return $result;

		if ( $req ) {
			$this->leave_notify_decision( $req->employee_id, 'sick', $status, $request->get_param( 'rejection_reason' ) );
			$employee = ET_Employees::get( $req->employee_id );
			ET_AuditLog::log( ( $employee ? $employee->name : '' ) . ' — طلب إجازة مرضية: ' . $this->leave_status_label( $status ) );
		}

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** GET /admin/permission/requests */
	public function admin_permission_get_requests( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		$items = array_map( array( $this, 'fmt_permission_request' ), ET_PermissionRequests::list_all(
			sanitize_text_field( (string) $request->get_param( 'status' ) ),
			(int) $request->get_param( 'employee_id' )
		) );
		return rest_ensure_response( array( 'requests' => $items ) );
	}

	/** POST /admin/permission/requests/decide */
	public function admin_permission_decide( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$id     = (int) $request->get_param( 'id' );
		$status = sanitize_text_field( (string) $request->get_param( 'status' ) );
		$req    = ET_PermissionRequests::get( $id );

		$result = ET_PermissionRequests::decide( $id, $status, $request->get_param( 'admin_notes' ), $request->get_param( 'rejection_reason' ) );
		if ( is_wp_error( $result ) ) return $result;

		if ( $req ) {
			$this->leave_notify_decision( $req->employee_id, 'permission', $status, $request->get_param( 'rejection_reason' ) );
			$employee = ET_Employees::get( $req->employee_id );
			ET_AuditLog::log( ( $employee ? $employee->name : '' ) . ' — طلب استئذان: ' . $this->leave_status_label( $status ) );
		}

		return rest_ensure_response( array( 'success' => true ) );
	}

	/** GET /admin/leave/balances — أرصدة كل الموظفين النشطين، للوحة إدارة الأرصدة */
	public function admin_leave_get_balances( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$employees = ET_Employees::active_for_picker();
		$items = array_map( function ( $e ) {
			$b = ET_LeaveBalances::compute( $e->id );
			$b['employee_name']     = $e->name;
			$b['department_name']   = $e->department_name;
			return $b;
		}, $employees );

		return rest_ensure_response( array(
			'balances' => $items,
			'settings' => array(
				'annual_base_days' => (float) ET_Settings::get()['leave_annual_base_days'],
				'monthly_accrual'  => (float) ET_Settings::get()['leave_monthly_accrual'],
			),
		) );
	}

	/** POST /admin/leave/balances/adjust — تعديل تاريخ استحقاق موظف و/أو رصيد يدوي إضافي */
	public function admin_leave_adjust_balance( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$employee_id = (int) $request->get_param( 'employee_id' );
		if ( ! ET_Employees::get( $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}

		ET_LeaveBalances::set(
			$employee_id,
			$request->get_param( 'accrual_start_date' ),
			$request->get_param( 'manual_adjustment_days' )
		);

		return rest_ensure_response( array( 'success' => true, 'balance' => ET_LeaveBalances::compute( $employee_id ) ) );
	}

	/** POST /admin/leave/settings — تعديل الرصيد السنوي الأساسي والتراكم الشهري من الإدارة (بدون Hard-coding) */
	public function admin_leave_update_settings( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$new = array();
		$base = $request->get_param( 'annual_base_days' );
		$rate = $request->get_param( 'monthly_accrual' );
		if ( $base !== null && $base !== '' ) $new['leave_annual_base_days'] = max( 0, (float) $base );
		if ( $rate !== null && $rate !== '' ) $new['leave_monthly_accrual'] = max( 0, (float) $rate );

		ET_Settings::update( $new );

		return rest_ensure_response( array( 'success' => true, 'settings' => ET_Settings::get() ) );
	}

	/* ===================================================================
	   نظام "الحضور والانصراف والتحضير" — Handlers
	   =================================================================== */

	/** يحدد "الإدارة" الحالية لتسجيلها في سجل التدقيق: اسم مستخدم ووردبريس إن كان مسجّلاً دخوله، وإلا تسمية عامة */
	private function attendance_admin_identity() {
		$uid = get_current_user_id();
		if ( $uid > 0 ) {
			$user = get_userdata( $uid );
			return array( $user ? $user->display_name : 'مدير النظام', $uid );
		}
		return array( 'مدير النظام (رمز دخول الإدارة)', 0 );
	}

	/** GET /attendance/settings — فترة دوام الموظف الحالي الفعلية (حسب حقل "الفترة": صباحي/مسائي/كلاهما) */
	public function attendance_get_settings( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$s = ET_Attendance::settings();
		$schedule = ET_Attendance::schedule_for_employee( ET_Employees::get( $employee_id ) );
		return rest_ensure_response( array(
			'work_start'    => $schedule['start'],
			'work_end'      => $schedule['end'],
			'grace_minutes' => $s['grace_minutes'],
			'work_hours'    => $s['work_hours'],
			'radius_meters' => $s['radius_meters'],
			'working_days'  => $s['working_days'],
			'location_set'  => $s['location_lat'] !== null && $s['location_lng'] !== null,
		) );
	}

	/** GET /attendance/today — حالة تحضير اليوم للموظف الحالي */
	public function attendance_get_today( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		return rest_ensure_response( ET_Attendance::day_status( $employee_id, current_time( 'Y-m-d' ) ) );
	}

	/** POST /attendance/check-in */
	public function attendance_check_in( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'attin_' . $this->client_ip(), 20, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$result = ET_Attendance::check_in( $employee_id, $request->get_param( 'lat' ), $request->get_param( 'lng' ), $request->get_param( 'accuracy' ) );
		if ( is_wp_error( $result ) ) return $result;

		return rest_ensure_response( array( 'success' => true, 'status' => ET_Attendance::day_status( $employee_id, current_time( 'Y-m-d' ) ) ) );
	}

	/** POST /attendance/check-out */
	public function attendance_check_out( WP_REST_Request $request ) {
		if ( ! ET_Security::rate_limit_ok( 'attout_' . $this->client_ip(), 20, 60 ) ) {
			return new WP_Error( 'et_rate_limited', __( 'محاولات كثيرة جدًا، حاول لاحقًا.', 'employee-tracker' ), array( 'status' => 429 ) );
		}
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;

		$result = ET_Attendance::check_out( $employee_id, $request->get_param( 'lat' ), $request->get_param( 'lng' ), $request->get_param( 'accuracy' ) );
		if ( is_wp_error( $result ) ) return $result;

		return rest_ensure_response( array( 'success' => true, 'status' => ET_Attendance::day_status( $employee_id, current_time( 'Y-m-d' ) ) ) );
	}

	/** GET /attendance/history — سجل حضور الموظف الحالي نفسه فقط */
	public function attendance_get_history( WP_REST_Request $request ) {
		$employee_id = ET_Security::verify_employee_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $employee_id ) ) return $employee_id;
		$to   = $request->get_param( 'date_to' ) ?: current_time( 'Y-m-d' );
		$from = $request->get_param( 'date_from' ) ?: date( 'Y-m-d', strtotime( $to . ' -29 days' ) );
		$rows = ET_Attendance::employee_history( $employee_id, $from, $to );
		if ( is_wp_error( $rows ) ) return $rows;
		return rest_ensure_response( array( 'items' => $rows ) );
	}

	/** GET /admin/attendance/day — تحضير كل الموظفين ليوم مُحدد (اليوم افتراضيًا) + إحصائيات */
	public function admin_attendance_get_day( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		$date = $request->get_param( 'date' ) ?: current_time( 'Y-m-d' );
		return rest_ensure_response( ET_Attendance::day_overview( $date ) );
	}

	/** GET /admin/attendance/settings */
	public function admin_attendance_get_settings( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		return rest_ensure_response( ET_Attendance::settings() );
	}

	/** POST /admin/attendance/settings/update */
	public function admin_attendance_update_settings( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$working_days = $request->get_param( 'working_days' );
		if ( is_string( $working_days ) ) {
			$decoded = json_decode( $working_days, true );
			$working_days = is_array( $decoded ) ? $decoded : array_filter( array_map( 'trim', explode( ',', $working_days ) ) );
		}

		$settings = ET_Attendance::update_settings( array(
			'morning_start' => $request->get_param( 'morning_start' ),
			'morning_end'   => $request->get_param( 'morning_end' ),
			'evening_start' => $request->get_param( 'evening_start' ),
			'evening_end'   => $request->get_param( 'evening_end' ),
			'grace_minutes' => $request->get_param( 'grace_minutes' ),
			'work_hours'    => $request->get_param( 'work_hours' ),
			'location_lat'  => $request->get_param( 'location_lat' ),
			'location_lng'  => $request->get_param( 'location_lng' ),
			'radius_meters' => $request->get_param( 'radius_meters' ),
			'working_days'  => $working_days,
		) );

		ET_AuditLog::log( 'تم تحديث إعدادات الدوام من الإدارة.' );

		return rest_ensure_response( array( 'success' => true, 'settings' => $settings ) );
	}

	/** GET /admin/attendance/employee-history — سجل حضور موظف مُحدد ضمن نطاق تاريخ */
	public function admin_attendance_employee_history( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		$employee_id = (int) $request->get_param( 'employee_id' );
		if ( ! $employee_id || ! ET_Employees::get( $employee_id ) ) {
			return new WP_Error( 'et_not_found', __( 'الموظف غير موجود.', 'employee-tracker' ), array( 'status' => 404 ) );
		}
		$to   = $request->get_param( 'date_to' ) ?: current_time( 'Y-m-d' );
		$from = $request->get_param( 'date_from' ) ?: date( 'Y-m-d', strtotime( $to . ' -29 days' ) );
		$rows = ET_Attendance::employee_history( $employee_id, $from, $to );
		if ( is_wp_error( $rows ) ) return $rows;
		return rest_ensure_response( array( 'items' => $rows ) );
	}

	/** POST /admin/attendance/manual-edit — تعديل يدوي، السبب إجباري، ويُسجَّل دائمًا في Audit Log منفصل */
	public function admin_attendance_manual_edit( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;

		list( $admin_label, $admin_user_id ) = $this->attendance_admin_identity();

		$result = ET_Attendance::manual_edit(
			(int) $request->get_param( 'employee_id' ),
			sanitize_text_field( (string) $request->get_param( 'date' ) ),
			sanitize_text_field( (string) $request->get_param( 'status' ) ),
			sanitize_text_field( (string) $request->get_param( 'check_in' ) ),
			sanitize_text_field( (string) $request->get_param( 'check_out' ) ),
			$request->get_param( 'reason' ),
			$request->get_param( 'notes' ),
			$admin_label,
			$admin_user_id
		);
		if ( is_wp_error( $result ) ) return $result;

		$employee = ET_Employees::get( (int) $request->get_param( 'employee_id' ) );
		if ( $employee ) {
			ET_Notifications::create_for_employee( $employee->id, sprintf( '✏️ تم تعديل سجل حضورك بتاريخ %s يدويًا من الإدارة.', $request->get_param( 'date' ) ) );
		}

		return rest_ensure_response( array( 'success' => true, 'status' => $result ) );
	}

	/** GET /admin/attendance/audit-logs */
	public function admin_attendance_get_audit( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		$rows = ET_Attendance::audit_logs(
			(int) $request->get_param( 'employee_id' ),
			sanitize_text_field( (string) $request->get_param( 'date_from' ) ),
			sanitize_text_field( (string) $request->get_param( 'date_to' ) )
		);
		return rest_ensure_response( array( 'items' => $rows ) );
	}

	/** GET /admin/attendance/report — تقرير مُجمّع (حضور/تأخير/غياب/ساعات عمل) ضمن نطاق تاريخ */
	public function admin_attendance_get_report( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		$to   = $request->get_param( 'date_to' ) ?: current_time( 'Y-m-d' );
		$from = $request->get_param( 'date_from' ) ?: date( 'Y-m-d', strtotime( $to . ' -29 days' ) );
		$rows = ET_Attendance::report_rows( $from, $to, (int) $request->get_param( 'employee_id' ) );
		return rest_ensure_response( array( 'items' => $rows, 'date_from' => $from, 'date_to' => $to ) );
	}

	/** GET /admin/attendance/report/export — نفس بيانات التقرير أعلاه، لكن كملف CSV يفتح مباشرة في Excel */
	public function admin_attendance_export_report( WP_REST_Request $request ) {
		$auth = ET_Security::verify_admin_session_token( $request->get_param( 'token' ) );
		if ( is_wp_error( $auth ) ) return $auth;
		$to   = $request->get_param( 'date_to' ) ?: current_time( 'Y-m-d' );
		$from = $request->get_param( 'date_from' ) ?: date( 'Y-m-d', strtotime( $to . ' -29 days' ) );
		$rows = ET_Attendance::report_rows( $from, $to, (int) $request->get_param( 'employee_id' ) );
		ET_Export::attendance_csv( $rows, $from, $to ); // ينهي التنفيذ (exit) بعد إرسال ملف CSV
	}
}

/* =========================================================================
   9) ET_Frontend — الشورت كود [employee_tracker] لصفحة الموظف (بدون Login)
   ========================================================================= */
class ET_Frontend {

	private static $instance = null;
	private $rendered = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function hooks() {
		add_shortcode( 'employee_tracker', array( $this, 'render_shortcode' ) );
	}

	public function render_shortcode( $atts ) {
		$this->rendered = true;
		$settings   = ET_Settings::get();
		$system_name = esc_html( $settings['system_name'] );
		$rest_url    = esc_url_raw( rest_url( ET_REST_API::NS ) );
		$nonce       = wp_create_nonce( 'wp_rest' );

		ob_start();
		?>
		<div id="et-app" class="et-app" dir="rtl" data-rest="<?php echo esc_attr( $rest_url ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
			<div class="et-admin-header-tools" id="et-global-tools">
				<input type="text" id="et-header-search" class="et-header-search" placeholder="🔍 بحث عام…" autocomplete="off" hidden>
				<div style="position:relative;">
					<button type="button" class="et-notif-bell" id="et-notif-bell" title="الإشعارات">🔔<span class="et-notif-badge" id="et-notif-badge" hidden>0</span></button>
					<div class="et-notif-panel" id="et-notif-panel" hidden>
						<div class="et-notif-panel-head"><b>الإشعارات</b><button type="button" id="et-notif-mark-read">تحديد الكل كمقروء</button></div>
						<div id="et-notif-list"></div>
						<div id="et-notif-empty" class="et-empty" hidden>لا توجد إشعارات.</div>
					</div>
				</div>
				<button type="button" class="et-dark-toggle" id="et-dark-toggle" title="الوضع الداكن">🌙</button>
			</div>

			<div class="et-card et-card--picker" id="et-view-picker">
			<div class="et-badge-top"><?php echo $system_name; ?></div>
			<h1 class="et-title">متابعة العمل اليومية</h1>
			<p class="et-subtitle">اختر اسمك للبدء، ويستغرق التحديث دقيقة أو دقيقتين فقط</p>
			<div class="et-search-wrap">
				<span class="et-search-icon">🔍</span>
				<input type="text" id="et-search-input" class="et-search-input" placeholder="ابحث عن اسمك…" autocomplete="off" />
				<ul id="et-search-results" class="et-search-results"></ul>
			</div>
			<div id="et-picker-msg" class="et-inline-msg" hidden></div>
			<button type="button" class="et-link-back" id="et-goto-admin" style="margin-top:16px;">🔐 دخول الإدارة</button>
		</div>

			<div class="et-card et-card--picker" id="et-view-code" hidden>
				<button type="button" class="et-link-back" id="et-code-back">‹ تغيير الاسم</button>
				<h1 class="et-title" id="et-code-greeting">🔐 مرحبًا</h1>
				<p class="et-subtitle">أدخل رمز الدخول الخاص بك للمتابعة</p>
				<input type="password" id="et-code-input" class="et-search-input" style="padding:12px 14px;" placeholder="رمز الدخول" autocomplete="off" inputmode="numeric" />
				<div id="et-code-msg" class="et-inline-msg et-inline-msg--error" hidden></div>
				<button type="button" class="et-submit-btn" id="et-code-submit" style="margin-top:14px;">دخول</button>
			</div>

			<div class="et-card" id="et-view-form" hidden>
				<!-- نفس هيكل لوحة الإدارة تمامًا (شريط جانبي + محتوى رئيسي)، بنفس الأصناف/الألوان،
				     بدل بطاقة "تبويبات أفقية" المخصصة أصلًا لهاتف بعرض ضيق — بطلب أن تتطابق واجهة
				     الموظف مع واجهة الإدارة شكلاً وتنظيمًا. -->
				<div id="et-employee-shell" class="et-admin-shell">
					<aside class="et-admin-sidebar">
						<div class="et-admin-sidebar-brand">
							<span id="et-greeting">👋 مرحبًا</span>
							<div class="et-streak-badge" id="et-streak-badge" hidden>🔥 <span id="et-streak-count">0</span> أيام متتالية</div>
						</div>
						<nav class="et-admin-nav">
							<button type="button" class="et-tab" id="et-tab-attendance">📍 <span>الحضور والانصراف</span></button>
							<button type="button" class="et-tab et-tab--active" id="et-tab-update">📝 <span>التحديث اليومي</span></button>
							<button type="button" class="et-tab" id="et-tab-tasks">📋 <span>مهامي الأسبوعية</span><span class="et-tab-count" id="et-tasks-count" hidden>0</span></button>
							<button type="button" class="et-tab" id="et-tab-help">🆘 <span>طلب مساعدة</span></button>
							<button type="button" class="et-tab" id="et-tab-replies">📨 <span>ردود الإدارة</span><span class="et-tab-count" id="et-replies-count" hidden>0</span></button>
							<button type="button" class="et-tab" id="et-tab-performance">📊 <span>مستوى أدائي</span></button>
							<button type="button" class="et-tab" id="et-tab-leave">🏖️ <span>الإجازات</span></button>
							<button type="button" class="et-tab" id="et-tab-permission">🕐 <span>الاستئذانات</span></button>
						</nav>
						<button type="button" class="et-admin-sidebar-logout" id="et-change-name">‹ تغيير الاسم</button>
					</aside>

					<div class="et-admin-main">
						<div id="et-panel-attendance" hidden>
							<div class="et-att-card">
								<div class="et-att-card-head">
									<span class="et-att-card-label">حالة اليوم</span>
									<span id="et-att-today-date" class="et-sub"></span>
								</div>
								<div id="et-att-status-badge" class="et-att-status et-att-status--gray">⚪ لم يسجل بعد</div>
								<div id="et-att-times" class="et-att-times" hidden>
									<div class="et-att-time-box"><span class="et-att-time-label">الحضور</span><span id="et-att-time-in" class="et-att-time-value">—</span></div>
									<div class="et-att-time-box"><span class="et-att-time-label">الانصراف</span><span id="et-att-time-out" class="et-att-time-value">—</span></div>
									<div class="et-att-time-box"><span class="et-att-time-label">ساعات العمل</span><span id="et-att-time-worked" class="et-att-time-value">—</span></div>
								</div>
								<div id="et-att-extra-info" class="et-sub" hidden style="margin-top:8px;"></div>
								<div id="et-att-msg" class="et-inline-msg" hidden style="margin-top:12px;"></div>
								<button type="button" class="et-submit-btn" id="et-att-checkin-btn" hidden>📍 تسجيل الحضور</button>
								<button type="button" class="et-submit-btn" id="et-att-checkout-btn" hidden style="background:var(--et-gold);">📍 تسجيل الانصراف</button>
							</div>

							<div class="et-tasks-heading" style="margin-top:20px;">سجل حضوري (آخر 30 يومًا)</div>
							<div id="et-att-history-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-att-history-empty" class="et-empty" hidden>لا يوجد سجل حضور بعد.</div>
							<div id="et-att-history-list"></div>
						</div>

						<div id="et-panel-update">
							<div id="et-already-msg" class="et-inline-msg et-inline-msg--info" hidden></div>

							<form id="et-update-form" class="et-form">
								<label class="et-label" style="margin-top:0;">ماذا أنجزت اليوم؟ <span class="et-req">*</span></label>
								<textarea name="achievements" class="et-textarea" rows="3" required placeholder="اكتب باختصار أهم الأعمال التي أنجزتها اليوم…"></textarea>

								<label class="et-label">ما الأعمال التي تعمل عليها حاليًا؟</label>
								<textarea name="current_tasks" class="et-textarea" rows="2" placeholder="اختياري"></textarea>

								<label class="et-label">هل واجهت مشكلة اليوم؟</label>
								<div class="et-radio-row">
									<label class="et-radio"><input type="radio" name="has_problem" value="0" checked> لا</label>
									<label class="et-radio"><input type="radio" name="has_problem" value="1"> نعم</label>
								</div>

								<div id="et-problem-fields" class="et-subfields" hidden>
									<label class="et-label">ما المشكلة التي واجهتها؟</label>
									<textarea name="problem_description" class="et-textarea" rows="2" placeholder="صف المشكلة بإيجاز"></textarea>

									<div class="et-grid-2">
										<div>
											<label class="et-label">مستوى المشكلة</label>
											<select name="problem_priority" class="et-select">
												<option value="low">منخفض</option>
												<option value="medium" selected>متوسط</option>
												<option value="high">عالي</option>
												<option value="critical">حرج</option>
											</select>
										</div>
										<div>
											<label class="et-label">تأثير المشكلة</label>
											<select name="problem_impact" class="et-select">
												<option value="لا يوجد تأثير كبير">لا يوجد تأثير كبير</option>
												<option value="تأخير بسيط">تأخير بسيط</option>
												<option value="تأخير في العمل">تأخير في العمل</option>
												<option value="توقف العمل">توقف العمل</option>
											</select>
										</div>
									</div>

									<label class="et-label">هل تحتاج إلى مساعدة؟</label>
									<div class="et-radio-row">
										<label class="et-radio"><input type="radio" name="assistance_required" value="0" checked> لا</label>
										<label class="et-radio"><input type="radio" name="assistance_required" value="1"> نعم</label>
									</div>
									<div id="et-assistance-field" hidden>
										<label class="et-label">ما المساعدة التي تحتاجها؟</label>
										<textarea name="assistance_description" class="et-textarea" rows="2"></textarea>
									</div>
								</div>

								<label class="et-label">ماذا ستعمل غدًا؟</label>
								<textarea name="tomorrow_plan" class="et-textarea" rows="2" placeholder="اختياري"></textarea>

								<label class="et-label">📎 إرفاق ملفات (اختياري)</label>
								<p class="et-file-hint">تقدر تضيف أكثر من ملف: اختر عدة ملفات دفعة واحدة (مع الضغط باستمرار على Ctrl أو Cmd)، أو اضغط "اختيار ملفات" أكثر من مرة وكل مرة تُضاف لقائمتك بدل ما تستبدلها.</p>
								<!-- id="et-file-input" بدون name عمدًا: لا نعتمد على FileList الأصلية للحقل عند
								     الإرسال (كل ضغطة على "اختيار ملفات" تستبدلها بالكامل بمعيار المتصفح، فيختفي أي
								     ملف مختار سابقًا). بدلها نبني قائمتنا الخاصة بجافاسكربت (state.selectedFiles)
								     تتراكم مع كل اختيار، ونُرفقها يدويًا بأسماء attachments[] عند الإرسال. -->
								<input type="file" id="et-file-input" class="et-file" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx" />
								<div id="et-file-list" class="et-file-list"></div>

								<div id="et-form-error" class="et-inline-msg et-inline-msg--error" hidden></div>

								<button type="submit" class="et-submit-btn" id="et-submit-btn">إرسال التحديث</button>
							</form>
						</div>

						<div id="et-panel-tasks" hidden>
							<div class="et-view-toggle">
								<button type="button" class="et-view-toggle-btn et-view-toggle-btn--active" id="et-my-view-toggle-list">📋 قائمة</button>
								<button type="button" class="et-view-toggle-btn" id="et-my-view-toggle-board">🗂 لوحتي</button>
							</div>
							<div id="et-tasks-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-tasks-empty" class="et-empty" hidden>لا توجد مهام أسبوعية حاليًا 👍</div>
							<div id="et-tasks-wrap" hidden>
								<div id="et-tasks-prev-section" hidden>
									<div class="et-tasks-heading">مهام سابقة غير منجزة</div>
									<ul class="et-tasks-list" id="et-tasks-prev-list"></ul>
								</div>
								<div id="et-tasks-current-section" hidden>
									<div class="et-tasks-heading">مهام هذا الأسبوع</div>
									<div id="et-tasks-current-list"></div>
								</div>
							</div>
							<div id="et-my-board" class="et-my-board" hidden></div>
						</div>

						<div id="et-panel-help" hidden>
							<p class="et-subtitle" style="margin-bottom:12px;">اختر مهمة مشتركة تعمل عليها مع زميل، ثم اختر الزميل: يمكنك طلب مساعدته بها، أو — إذا أنجزت جزءك منها — تحويل الدور له مباشرة ليكمل باقي العمل على نفس المهمة.</p>

							<div id="et-help-no-tasks" class="et-empty" hidden>لا توجد لديك حاليًا أي مهام لطلب المساعدة بشأنها.</div>

							<div id="et-help-form-wrap" hidden>
								<label class="et-label" style="margin-top:0;">المهمة المشتركة</label>
								<select id="et-help-task-select" class="et-select"></select>

								<label class="et-label">الزميل</label>
								<select id="et-help-peer-select" class="et-select"></select>

								<div id="et-help-pending-box"></div>

								<div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--et-line);">
									<label class="et-label" style="margin-top:0;">🆘 طلب مساعدة (تبقيان تعملان على المهمة معًا)</label>
									<label class="et-label">نوع المساعدة</label>
									<select id="et-help-type-select" class="et-select"></select>
									<label class="et-label">رسالة</label>
									<textarea id="et-help-message-input" class="et-textarea" rows="2" placeholder="وضّح المطلوب…"></textarea>
									<label class="et-label">📎 إرفاق ملف العمل (اختياري)</label>
									<input type="file" id="et-help-file-input" class="et-file" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx">
									<div id="et-help-file-name" class="et-sub" hidden></div>
									<div id="et-help-msg" class="et-inline-msg" hidden></div>
									<button type="button" class="et-submit-btn" id="et-help-submit-btn" style="margin-top:8px;">إرسال طلب المساعدة</button>
								</div>

								<div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--et-line);">
									<label class="et-label" style="margin-top:0;">✅ أنجزت جزئي — تحويل الدور للزميل</label>
									<p class="et-sub" style="margin-top:2px;">يُسجَّل جزءك من هذه المهمة كمُنجَز (100%) تلقائيًا، ويصل الزميل المختار بإشعار وبريد أنّ دوره جاء ليكمل باقي العمل.</p>
									<textarea id="et-handoff-message-input" class="et-textarea" rows="2" placeholder="رسالة اختيارية توضّح ما أنجزته وما تبقّى…"></textarea>
									<label class="et-label">📎 إرفاق ملف العمل الذي اشتغلت عليه (اختياري)</label>
									<input type="file" id="et-handoff-file-input" class="et-file" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx">
									<div id="et-handoff-file-name" class="et-sub" hidden></div>
									<div id="et-handoff-msg" class="et-inline-msg" hidden></div>
									<button type="button" class="et-submit-btn" id="et-handoff-submit-btn" style="margin-top:8px;">أنجزت جزئي وتحويل الدور</button>
								</div>
							</div>
						</div>

						<div id="et-panel-replies" hidden>
							<div id="et-replies-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-replies-empty" class="et-empty" hidden>لا توجد تعليقات من الإدارة على تحديثاتك بعد.</div>
							<div id="et-replies-list"></div>
						</div>

						<div id="et-panel-performance" hidden>
							<input type="month" id="et-perf-month" class="et-perf-month">
							<div id="et-perf-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-perf-content"></div>
						</div>

						<div id="et-panel-leave" hidden>
							<div class="et-view-toggle">
								<button type="button" class="et-view-toggle-btn et-view-toggle-btn--active" id="et-leave-subtab-annual">🏖️ الإجازة السنوية</button>
								<button type="button" class="et-view-toggle-btn" id="et-leave-subtab-sick">🩺 الأعذار الطبية / المرضية</button>
							</div>

							<div id="et-leave-annual-section">
								<div id="et-leave-balance-loading" class="et-empty">جارِ التحميل…</div>
								<div id="et-leave-balance-cards" class="et-leave-balance-cards" hidden>
									<div class="et-leave-balance-card"><div class="et-leave-balance-num" id="et-lb-remaining">0</div><div class="et-leave-balance-label">الرصيد المتبقي</div></div>
									<div class="et-leave-balance-card"><div class="et-leave-balance-num" id="et-lb-used">0</div><div class="et-leave-balance-label">الرصيد المستخدم</div></div>
									<div class="et-leave-balance-card"><div class="et-leave-balance-num" id="et-lb-entitled">0</div><div class="et-leave-balance-label">الرصيد المستحق</div></div>
								</div>
								<div class="et-task-progress-wrap" id="et-lb-progress-wrap" hidden>
									<div class="et-task-progress-bar"><div class="et-task-progress-fill" id="et-lb-progress-fill" style="width:0%"></div></div>
									<div class="et-task-progress-label" id="et-lb-progress-label">0%</div>
								</div>

								<button type="button" class="et-submit-btn" id="et-leave-new-btn" style="margin-top:14px;">+ طلب إجازة سنوية جديدة</button>

								<div id="et-leave-form-wrap" class="et-form" hidden style="margin-top:12px;">
									<div class="et-grid-2">
										<div>
											<label class="et-label" style="margin-top:0;">تاريخ البداية <span class="et-req">*</span></label>
											<input type="date" id="et-leave-start" class="et-select">
										</div>
										<div>
											<label class="et-label" style="margin-top:0;">تاريخ النهاية <span class="et-req">*</span></label>
											<input type="date" id="et-leave-end" class="et-select">
										</div>
									</div>
									<div id="et-leave-days-preview" class="et-sub" style="margin-top:6px;"></div>
									<label class="et-label">ملاحظات (اختياري)</label>
									<textarea id="et-leave-notes" class="et-textarea" rows="2"></textarea>
									<div id="et-leave-msg" class="et-inline-msg" hidden></div>
									<button type="button" class="et-submit-btn" id="et-leave-submit-btn" style="margin-top:8px;">إرسال الطلب</button>
								</div>

								<div class="et-tasks-heading" style="margin-top:18px;">طلباتي السابقة</div>
								<div id="et-leave-list-loading" class="et-empty">جارِ التحميل…</div>
								<div id="et-leave-list-empty" class="et-empty" hidden>لا توجد طلبات إجازة سنوية بعد.</div>
								<div id="et-leave-list"></div>
							</div>

							<div id="et-leave-sick-section" hidden>
								<button type="button" class="et-submit-btn" id="et-sick-new-btn">+ تقديم إجازة مرضية / عذر طبي</button>

								<div id="et-sick-form-wrap" class="et-form" hidden style="margin-top:12px;">
									<div class="et-grid-2">
										<div>
											<label class="et-label" style="margin-top:0;">تاريخ البداية <span class="et-req">*</span></label>
											<input type="date" id="et-sick-start" class="et-select">
										</div>
										<div>
											<label class="et-label" style="margin-top:0;">تاريخ النهاية <span class="et-req">*</span></label>
											<input type="date" id="et-sick-end" class="et-select">
										</div>
									</div>
									<label class="et-label">📎 إرفاق العذر / التقرير الطبي</label>
									<input type="file" id="et-sick-file-input" class="et-file" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx">
									<div id="et-sick-file-name" class="et-sub" hidden></div>
									<label class="et-label">ملاحظات (اختياري)</label>
									<textarea id="et-sick-notes" class="et-textarea" rows="2"></textarea>
									<div id="et-sick-msg" class="et-inline-msg" hidden></div>
									<button type="button" class="et-submit-btn" id="et-sick-submit-btn" style="margin-top:8px;">إرسال</button>
								</div>

								<div class="et-tasks-heading" style="margin-top:18px;">سجل الإجازات المرضية</div>
								<div id="et-sick-list-loading" class="et-empty">جارِ التحميل…</div>
								<div id="et-sick-list-empty" class="et-empty" hidden>لا توجد إجازات مرضية سابقة.</div>
								<div id="et-sick-list"></div>
							</div>
						</div>

						<div id="et-panel-permission" hidden>
							<button type="button" class="et-submit-btn" id="et-permission-new-btn">+ طلب استئذان جديد</button>

							<div id="et-permission-form-wrap" class="et-form" hidden style="margin-top:12px;">
								<div class="et-grid-2">
									<div>
										<label class="et-label" style="margin-top:0;">التاريخ <span class="et-req">*</span></label>
										<input type="date" id="et-permission-date" class="et-select">
									</div>
									<div>
										<label class="et-label" style="margin-top:0;">سبب الاستئذان</label>
										<input type="text" id="et-permission-reason" class="et-select" placeholder="مثال: مراجعة طبية">
									</div>
								</div>
								<div class="et-grid-2">
									<div>
										<label class="et-label">وقت الخروج <span class="et-req">*</span></label>
										<input type="time" id="et-permission-time-out" class="et-select">
									</div>
									<div>
										<label class="et-label">الوقت المتوقع للعودة (اختياري)</label>
										<input type="time" id="et-permission-time-return" class="et-select">
									</div>
								</div>
								<label class="et-label">ملاحظات (اختياري)</label>
								<textarea id="et-permission-notes" class="et-textarea" rows="2"></textarea>
								<div id="et-permission-msg" class="et-inline-msg" hidden></div>
								<button type="button" class="et-submit-btn" id="et-permission-submit-btn" style="margin-top:8px;">إرسال الطلب</button>
							</div>

							<div class="et-tasks-heading" style="margin-top:18px;">طلباتي السابقة</div>
							<div id="et-permission-list-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-permission-list-empty" class="et-empty" hidden>لا توجد طلبات استئذان بعد.</div>
							<div id="et-permission-list"></div>
						</div>
					</div>
				</div>
			</div>

			<div class="et-card et-card--success" id="et-view-success" hidden>
				<div class="et-success-icon">✅</div>
				<h1 class="et-title">تم تسجيل تحديثك بنجاح</h1>
				<p class="et-subtitle">شكرًا لك، استمر في الإنجاز 👏</p>
				<button type="button" class="et-link-back" id="et-success-back">‹ الرجوع للصفحة الرئيسية</button>
			</div>

			<div class="et-card" id="et-view-admin" hidden>
				<button type="button" class="et-link-back" id="et-admin-back">‹ رجوع لصفحة الموظفين</button>

				<div id="et-admin-login-box">
					<h1 class="et-title">🔐 دخول الإدارة</h1>
					<p class="et-subtitle">أدخل الرمز السري الخاص بالإدارة للاطلاع على مهام الموظفين ومتابعتها معهم.</p>
					<input type="password" id="et-admin-code-input" class="et-search-input" style="padding:12px 14px;" placeholder="الرمز السري" autocomplete="off" />
					<div id="et-admin-login-msg" class="et-inline-msg et-inline-msg--error" hidden></div>
					<button type="button" class="et-submit-btn" id="et-admin-login-btn">دخول</button>
				</div>

				<div id="et-admin-panel" hidden class="et-admin-shell">
					<aside class="et-admin-sidebar">
						<div class="et-admin-sidebar-brand">🔐 لوحة الإدارة</div>
						<nav class="et-admin-nav">
							<button type="button" class="et-tab et-tab--active" id="et-admin-tab-dashboard">🏠 <span>لوحة القيادة</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-attendance">📍 <span>الحضور والانصراف</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-view">📋 <span>متابعة المهام</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-add">➕ <span>رفع مهام جديدة</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-sent">📨 <span>المهام المرسلة</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-performance">📊 <span>مستوى الأداء</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-projects">🗺️ <span>المشاريع</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-team">👥 <span>الفريق</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-report">📈 <span>تقرير المهام</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-audit">🗂️ <span>سجل التدقيق</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-leave">🏖️ <span>الإجازات السنوية</span><span class="et-tab-count" id="et-admin-leave-count" hidden>0</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-sick">🩺 <span>الإجازات المرضية</span><span class="et-tab-count" id="et-admin-sick-count" hidden>0</span></button>
							<button type="button" class="et-tab" id="et-admin-tab-permission">🕐 <span>الاستئذانات</span><span class="et-tab-count" id="et-admin-permission-count" hidden>0</span></button>
						</nav>
						<button type="button" class="et-admin-sidebar-logout" id="et-admin-logout">خروج ‹</button>
					</aside>

					<div class="et-admin-main">
						<div id="et-admin-panel-attendance" hidden>
							<div class="et-view-toggle">
								<button type="button" class="et-view-toggle-btn et-view-toggle-btn--active" id="et-att-subtab-day">📅 تحضير اليوم</button>
								<button type="button" class="et-view-toggle-btn" id="et-att-subtab-reports">📈 التقارير</button>
								<button type="button" class="et-view-toggle-btn" id="et-att-subtab-audit">🗂️ سجل التعديلات</button>
								<button type="button" class="et-view-toggle-btn" id="et-att-subtab-settings">⚙️ إعدادات الدوام</button>
							</div>

							<div id="et-att-day-section">
								<div class="et-grid-2" style="margin-bottom:12px;">
									<div>
										<label class="et-label" style="margin-top:0;">التاريخ</label>
										<input type="date" id="et-att-day-date" class="et-select">
									</div>
									<div>
										<label class="et-label" style="margin-top:0;">الحالة</label>
										<select id="et-att-day-status-filter" class="et-select">
											<option value="">الكل</option>
											<option value="present">🟢 حاضر</option>
											<option value="late">🟡 متأخر</option>
											<option value="absent">🔴 غائب</option>
											<option value="leave">🔵 إجازة</option>
											<option value="sick">🟣 إجازة مرضية</option>
											<option value="permission">🟠 استئذان</option>
											<option value="not_yet">⚪ لم يسجل بعد</option>
										</select>
									</div>
								</div>
								<div class="et-grid-2" style="margin-bottom:14px;">
									<div>
										<label class="et-label" style="margin-top:0;">بحث (الاسم / القسم)</label>
										<input type="text" id="et-att-day-search" class="et-select" placeholder="اكتب اسم الموظف أو القسم...">
									</div>
								</div>
								<div id="et-att-day-stats" class="et-dash-counts"></div>
								<div id="et-att-day-loading" class="et-empty">جارِ التحميل…</div>
								<div id="et-att-day-empty" class="et-empty" hidden>لا يوجد موظفون نشطون.</div>
								<div class="et-table-wrap" id="et-att-day-table-wrap" hidden>
									<table class="et-table">
										<thead><tr><th>الموظف</th><th>القسم</th><th>الحالة</th><th>الحضور</th><th>الانصراف</th><th>التأخير</th><th>ساعات العمل</th><th></th></tr></thead>
										<tbody id="et-att-day-tbody"></tbody>
									</table>
								</div>
							</div>

							<div id="et-att-reports-section" hidden>
								<div class="et-grid-2" style="margin-bottom:6px;">
									<div>
										<label class="et-label" style="margin-top:0;">الموظف</label>
										<div class="et-search-wrap">
											<input type="text" id="et-att-report-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
											<input type="hidden" id="et-att-report-employee-id" value="">
											<ul id="et-att-report-employee-results" class="et-search-results et-search-results--overlay"></ul>
										</div>
									</div>
									<div></div>
								</div>
								<div class="et-grid-2" style="margin-bottom:12px;">
									<div><label class="et-label">من تاريخ</label><input type="date" id="et-att-report-from" class="et-select"></div>
									<div><label class="et-label">إلى تاريخ</label><input type="date" id="et-att-report-to" class="et-select"></div>
								</div>
								<button type="button" class="et-submit-btn" id="et-att-report-export-btn" style="width:auto;margin-top:0;padding:10px 18px;">⬇️ Export Excel</button>
								<div id="et-att-report-loading" class="et-empty" style="margin-top:14px;">جارِ التحميل…</div>
								<div id="et-att-report-empty" class="et-empty" hidden>لا توجد بيانات ضمن هذا النطاق.</div>
								<div class="et-table-wrap" id="et-att-report-table-wrap" hidden style="margin-top:14px;">
									<table class="et-table">
										<thead><tr><th>الموظف</th><th>القسم</th><th>حاضر</th><th>متأخر</th><th>غائب</th><th>إجازة</th><th>مرضية</th><th>استئذان</th><th>دقائق التأخير</th><th>ساعات العمل</th></tr></thead>
										<tbody id="et-att-report-tbody"></tbody>
									</table>
								</div>
							</div>

							<div id="et-att-audit-section" hidden>
								<div class="et-grid-2" style="margin-bottom:12px;">
									<div>
										<label class="et-label" style="margin-top:0;">الموظف</label>
										<div class="et-search-wrap">
											<input type="text" id="et-att-audit-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
											<input type="hidden" id="et-att-audit-employee-id" value="">
											<ul id="et-att-audit-employee-results" class="et-search-results et-search-results--overlay"></ul>
										</div>
									</div>
									<div></div>
								</div>
								<div id="et-att-audit-loading" class="et-empty">جارِ التحميل…</div>
								<div id="et-att-audit-empty" class="et-empty" hidden>لا توجد تعديلات مسجّلة بعد.</div>
								<div id="et-att-audit-list"></div>
							</div>

							<div id="et-att-settings-section" hidden>
								<div class="et-form">
									<p class="et-subtitle" style="margin-bottom:6px;">لكل موظف "فترة" مُحدَّدة أصلاً من صفحة الموظفين (صباحية / مسائية / كلاهما) — تُطبَّق أوقات الفترة المطابقة تلقائيًا عند حساب تأخيره وغيابه. موظف "كلا الفترتين" يُحتسب حضوره/انصرافه على دوام متواصل من بداية الفترة الصباحية حتى نهاية الفترة المسائية.</p>
									<div class="et-tasks-heading" style="margin-top:10px;">☀️ الفترة الصباحية</div>
									<div class="et-grid-2">
										<div><label class="et-label" style="margin-top:0;">بداية الفترة الصباحية</label><input type="time" id="et-att-set-morning-start" class="et-select"></div>
										<div><label class="et-label" style="margin-top:0;">نهاية الفترة الصباحية</label><input type="time" id="et-att-set-morning-end" class="et-select"></div>
									</div>
									<div class="et-tasks-heading">🌙 الفترة المسائية</div>
									<div class="et-grid-2">
										<div><label class="et-label" style="margin-top:0;">بداية الفترة المسائية</label><input type="time" id="et-att-set-evening-start" class="et-select"></div>
										<div><label class="et-label" style="margin-top:0;">نهاية الفترة المسائية</label><input type="time" id="et-att-set-evening-end" class="et-select"></div>
									</div>
									<div class="et-grid-2">
										<div><label class="et-label">فترة السماح (دقيقة)</label><input type="number" min="0" id="et-att-set-grace" class="et-select"></div>
										<div><label class="et-label">عدد ساعات الدوام</label><input type="number" min="0" step="0.5" id="et-att-set-hours" class="et-select"></div>
									</div>
									<label class="et-label">أيام العمل</label>
									<div id="et-att-set-days" class="et-radio-row" style="flex-wrap:wrap;"></div>
									<div class="et-grid-2">
										<div><label class="et-label">Latitude (موقع المعهد)</label><input type="text" id="et-att-set-lat" class="et-select" placeholder="مثال: 24.7136"></div>
										<div><label class="et-label">Longitude (موقع المعهد)</label><input type="text" id="et-att-set-lng" class="et-select" placeholder="مثال: 46.6753"></div>
									</div>
									<label class="et-label">نطاق GPS المسموح (متر)</label>
									<input type="number" min="1" id="et-att-set-radius" class="et-select">
									<div id="et-att-set-msg" class="et-inline-msg" hidden style="margin-top:10px;"></div>
									<button type="button" class="et-submit-btn" id="et-att-set-save" style="margin-top:14px;">حفظ إعدادات الدوام</button>
								</div>
							</div>
						</div>

						<div id="et-admin-panel-team" hidden>
							<div id="et-team-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-team-list" class="et-team-grid"></div>
						</div>

						<div id="et-admin-panel-report" hidden>
							<p class="et-subtitle" style="margin-bottom:12px;">تقرير أداء المهام لكل موظف: عدد المهام المسندة، المنجزة، المتأخرة (حسب تاريخ الاستحقاق، وحسب يوم العمل المحدد)، ونسبة الإنجاز — اختر نطاق تاريخ (قد يجمع عدة أسابيع معًا) وموظفًا معينًا اختياريًا.</p>
							<div style="margin-bottom:6px;">
								<label class="et-label" style="margin-top:0;">الموظف</label>
								<div class="et-search-wrap">
									<input type="text" id="et-admin-report-filter-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
									<input type="hidden" id="et-admin-report-filter-employee" value="">
									<ul id="et-admin-report-filter-employee-results" class="et-search-results"></ul>
								</div>
							</div>
							<div class="et-grid-2" style="margin-bottom:12px;">
								<div>
									<label class="et-label" style="margin-top:0;">من تاريخ</label>
									<input type="date" id="et-admin-report-date-from" class="et-select">
								</div>
								<div>
									<label class="et-label" style="margin-top:0;">إلى تاريخ</label>
									<input type="date" id="et-admin-report-date-to" class="et-select">
								</div>
							</div>
							<div id="et-admin-report-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-admin-report-empty" class="et-empty" hidden>لا توجد مهام مسندة لأي موظف بهذا النطاق.</div>
							<div id="et-admin-report-list"></div>
						</div>

						<div id="et-admin-panel-audit" hidden>
							<div id="et-audit-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-audit-empty" class="et-empty" hidden>لا توجد أحداث مسجّلة بعد.</div>
							<div id="et-audit-list"></div>
						</div>


						<div id="et-admin-panel-leave" hidden>
							<div class="et-view-toggle">
								<button type="button" class="et-view-toggle-btn et-view-toggle-btn--active" id="et-admin-leave-subtab-requests">الطلبات</button>
								<button type="button" class="et-view-toggle-btn" id="et-admin-leave-subtab-balances">أرصدة الموظفين</button>
								<button type="button" class="et-view-toggle-btn" id="et-admin-leave-subtab-addpast">+ إضافة إجازة سابقة</button>
							</div>

							<div id="et-admin-leave-requests-section">
								<div class="et-grid-2" style="margin-bottom:12px;">
									<div>
										<label class="et-label" style="margin-top:0;">الموظف</label>
										<div class="et-search-wrap">
											<input type="text" id="et-admin-leave-filter-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
											<input type="hidden" id="et-admin-leave-filter-employee" value="">
											<ul id="et-admin-leave-filter-employee-results" class="et-search-results et-search-results--overlay"></ul>
										</div>
									</div>
									<div>
										<label class="et-label" style="margin-top:0;">الحالة</label>
										<select id="et-admin-leave-filter-status" class="et-select">
											<option value="">الكل</option>
											<option value="pending">قيد المراجعة</option>
											<option value="approved">موافق عليه</option>
											<option value="rejected">مرفوض</option>
											<option value="cancelled">ملغي</option>
										</select>
									</div>
								</div>
								<div id="et-admin-leave-loading" class="et-empty">جارِ التحميل…</div>
								<div id="et-admin-leave-empty" class="et-empty" hidden>لا توجد طلبات إجازة سنوية.</div>
								<div id="et-admin-leave-list"></div>
							</div>

							<div id="et-admin-leave-balances-section" hidden>
								<div id="et-admin-balances-loading" class="et-empty">جارِ التحميل…</div>
								<div id="et-admin-balances-list"></div>
							</div>

							<div id="et-admin-leave-addpast-section" hidden>
								<div class="et-form">
									<label class="et-label" style="margin-top:0;">الموظف <span class="et-req">*</span></label>
									<div class="et-search-wrap">
										<input type="text" id="et-admin-addpast-employee-input" class="et-select et-search-input" placeholder="اكتب اسم الموظف" autocomplete="off" style="padding:10px 12px;">
										<input type="hidden" id="et-admin-addpast-employee-id" value="">
										<ul id="et-admin-addpast-employee-results" class="et-search-results et-search-results--overlay"></ul>
									</div>
									<div class="et-grid-2">
										<div><label class="et-label">من تاريخ</label><input type="date" id="et-admin-addpast-start" class="et-select"></div>
										<div><label class="et-label">إلى تاريخ</label><input type="date" id="et-admin-addpast-end" class="et-select"></div>
									</div>
									<div id="et-admin-addpast-days-preview" class="et-sub"></div>
									<label class="et-label">ملاحظات</label>
									<textarea id="et-admin-addpast-notes" class="et-textarea" rows="2"></textarea>
									<div id="et-admin-addpast-msg" class="et-inline-msg" hidden></div>
									<button type="button" class="et-submit-btn" id="et-admin-addpast-submit" style="margin-top:8px;">تسجيل الإجازة السابقة</button>
								</div>
							</div>
						</div>

						<div id="et-admin-panel-sick" hidden>
								<div class="et-grid-2" style="margin-bottom:12px;">
									<div>
										<label class="et-label" style="margin-top:0;">الموظف</label>
										<div class="et-search-wrap">
											<input type="text" id="et-admin-sick-filter-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
											<input type="hidden" id="et-admin-sick-filter-employee" value="">
											<ul id="et-admin-sick-filter-employee-results" class="et-search-results et-search-results--overlay"></ul>
										</div>
									</div>
									<div>
										<label class="et-label" style="margin-top:0;">الحالة</label>
										<select id="et-admin-sick-filter-status" class="et-select">
											<option value="">الكل</option>
											<option value="pending">قيد المراجعة</option>
											<option value="approved">موافق عليه</option>
											<option value="rejected">مرفوض</option>
										</select>
									</div>
								</div>
							<div id="et-admin-sick-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-admin-sick-empty" class="et-empty" hidden>لا توجد طلبات إجازة مرضية.</div>
							<div id="et-admin-sick-list"></div>
						</div>

						<div id="et-admin-panel-permission" hidden>
								<div class="et-grid-2" style="margin-bottom:12px;">
									<div>
										<label class="et-label" style="margin-top:0;">الموظف</label>
										<div class="et-search-wrap">
											<input type="text" id="et-admin-permission-filter-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
											<input type="hidden" id="et-admin-permission-filter-employee" value="">
											<ul id="et-admin-permission-filter-employee-results" class="et-search-results et-search-results--overlay"></ul>
										</div>
									</div>
									<div>
										<label class="et-label" style="margin-top:0;">الحالة</label>
										<select id="et-admin-permission-filter-status" class="et-select">
											<option value="">الكل</option>
											<option value="pending">قيد المراجعة</option>
											<option value="approved">موافق عليه</option>
											<option value="rejected">مرفوض</option>
										</select>
									</div>
								</div>
							<div id="et-admin-permission-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-admin-permission-empty" class="et-empty" hidden>لا توجد طلبات استئذان.</div>
							<div id="et-admin-permission-list"></div>
						</div>
					<div id="et-admin-panel-dashboard">
						<div id="et-dash-counts" class="et-dash-counts"></div>

						<div class="et-dash-grid">
							<div class="et-dash-section">
								<div class="et-dash-section-title">👥 ماذا يحدث الآن؟</div>
								<div id="et-dash-now-doing" class="et-dash-now-doing"></div>
								<div id="et-dash-now-doing-empty" class="et-empty" hidden>لا يوجد عمل جارٍ حاليًا.</div>
							</div>

							<div class="et-dash-section">
								<div class="et-dash-section-title">⚠️ المشاكل الحالية</div>
								<div id="et-dash-problems" class="et-dash-problems"></div>
								<div id="et-dash-problems-empty" class="et-empty" hidden>لا توجد مشاكل حاليًا. 🎉</div>
							</div>

							<div class="et-dash-section">
								<div class="et-dash-section-title">🗺️ سير المشاريع</div>
								<div id="et-dash-projects" class="et-dash-projects"></div>
								<div id="et-dash-projects-empty" class="et-empty" hidden>لا توجد مشاريع بعد.</div>
							</div>

							<div class="et-dash-section">
								<div class="et-dash-section-title">🕒 أحداث اليوم</div>
								<div id="et-dash-timeline" class="et-dash-timeline"></div>
								<div id="et-dash-timeline-empty" class="et-empty" hidden>لا توجد أحداث اليوم بعد.</div>
							</div>
						</div>

						<div id="et-dash-loading" class="et-empty">جارِ التحميل…</div>
					</div>

					<div id="et-admin-panel-view" hidden>
						<div class="et-grid-2" style="margin-bottom:6px;">
							<div>
								<label class="et-label" style="margin-top:0;">الموظف</label>
								<div class="et-search-wrap">
									<input type="text" id="et-admin-filter-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
									<input type="hidden" id="et-admin-filter-employee" value="">
									<ul id="et-admin-filter-employee-results" class="et-search-results"></ul>
								</div>
							</div>
							<div>
								<label class="et-label" style="margin-top:0;">الأسبوع</label>
								<input type="date" id="et-admin-filter-week" class="et-select">
							</div>
						</div>
						<div class="et-view-toggle">
							<button type="button" class="et-view-toggle-btn et-view-toggle-btn--active" id="et-view-toggle-list">📋 قائمة</button>
							<button type="button" class="et-view-toggle-btn" id="et-view-toggle-kanban">🗂 Kanban</button>
						</div>
						<div id="et-admin-tasks-loading" class="et-empty">جارِ التحميل…</div>
						<div id="et-admin-tasks-empty" class="et-empty" hidden>لا توجد مهام لهذا الأسبوع.</div>
						<div id="et-admin-tasks-list"></div>
						<div id="et-admin-kanban-board" class="et-kanban-board" hidden></div>
					</div>

					<div id="et-admin-panel-add" hidden>
						<label class="et-label" style="margin-top:0;">الموظف *</label>
						<div class="et-search-wrap">
							<input type="text" id="et-admin-add-employee-input" class="et-select et-search-input" placeholder="اكتب اسم الموظف…" autocomplete="off" style="padding:10px 12px;">
							<input type="hidden" id="et-admin-add-employee" value="">
							<ul id="et-admin-add-employee-results" class="et-search-results"></ul>
						</div>

						<label class="et-label">بداية الأسبوع *</label>
						<input type="date" id="et-admin-add-week" class="et-select">

						<label class="et-label">المهام</label>
						<div id="et-admin-add-rows"></div>
						<button type="button" class="et-link-back" id="et-admin-add-row-btn" style="margin-top:2px;">+ إضافة مهمة أخرى</button>

						<label class="et-radio" style="margin-top:16px;"><input type="checkbox" id="et-admin-add-notify" checked> إرسال بريد إلكتروني للموظف بالمهام الجديدة</label>

						<div id="et-admin-add-msg" class="et-inline-msg" hidden></div>
						<button type="button" class="et-submit-btn" id="et-admin-add-submit">إضافة المهام</button>
					</div>

					<div id="et-admin-panel-sent" hidden>
						<p class="et-subtitle" style="margin-bottom:12px;">كل المهام والتحديثات اليومية التي أرسلها الموظفون، مع مرفقاتها — يمكنك التعليق عليها وسيصل تعليقك للموظف فورًا.</p>
						<div class="et-grid-2" style="margin-bottom:6px;">
							<div>
								<label class="et-label" style="margin-top:0;">الموظف</label>
								<div class="et-search-wrap">
									<input type="text" id="et-admin-sent-filter-employee-input" class="et-select et-search-input" placeholder="كل الموظفين (اكتب للبحث)" autocomplete="off" style="padding:10px 12px;">
									<input type="hidden" id="et-admin-sent-filter-employee" value="">
									<ul id="et-admin-sent-filter-employee-results" class="et-search-results"></ul>
								</div>
							</div>
						</div>
						<div id="et-admin-sent-loading" class="et-empty">جارِ التحميل…</div>
						<div id="et-admin-sent-empty" class="et-empty" hidden>لا توجد مهام مرسلة بعد.</div>
						<div id="et-admin-sent-list"></div>
					</div>

					<div id="et-admin-panel-performance" hidden>
						<p class="et-subtitle" style="margin-bottom:12px;">مستوى أداء كل موظف هذا الشهر، محسوب تلقائيًا من: إنجاز المهام في وقتها، الانتظام في إرسال التحديث اليومي، وقلة المشاكل/طلبات المساعدة المتكررة.</p>
						<input type="month" id="et-admin-perf-month" class="et-perf-month">
						<div id="et-admin-perf-loading" class="et-empty">جارِ التحميل…</div>
						<div id="et-admin-perf-empty" class="et-empty" hidden>لا يوجد موظفون نشطون.</div>
						<div id="et-admin-perf-list"></div>
					</div>

					<div id="et-admin-panel-projects" hidden>
						<div id="et-admin-projects-list-view">
							<p class="et-subtitle" style="margin-bottom:12px;">اجمع عدة مهام مترابطة في مشروع واحد بترتيب متسلسل، لترى فورًا وين توقف العمل ولماذا — بدل جدول مهام منفصل.</p>
							<div class="et-project-new-form">
								<input type="text" id="et-project-new-title" placeholder="اسم المشروع الجديد">
								<button type="button" id="et-project-new-submit">إنشاء مشروع</button>
							</div>
							<div id="et-projects-loading" class="et-empty">جارِ التحميل…</div>
							<div id="et-projects-empty" class="et-empty" hidden>لا توجد مشاريع بعد. أنشئ أول مشروع من الأعلى.</div>
							<div id="et-projects-list"></div>
						</div>
						<div id="et-admin-project-detail-view" hidden>
							<button type="button" class="et-project-back" id="et-project-back-btn">→ رجوع لكل المشاريع</button>
							<div class="et-project-detail-title" id="et-project-detail-title"></div>
							<div class="et-project-detail-desc" id="et-project-detail-desc"></div>
							<div id="et-project-chain"></div>

							<div class="et-project-link-form" id="et-project-new-task-form" style="flex-direction:column;align-items:stretch;">
								<div style="width:100%;">
									<label style="margin-top:0;">➕ إنشاء مهمة جديدة مشتركة لهذا المشروع</label>
									<input type="text" id="et-project-task-title" class="et-select" placeholder="عنوان المهمة" style="margin-bottom:8px;">
									<div class="et-grid-2" style="margin-bottom:8px;">
										<select id="et-project-task-day" class="et-select">
											<option value="">بدون تحديد يوم</option>
											<option value="sunday">الأحد</option>
											<option value="monday">الاثنين</option>
											<option value="tuesday">الثلاثاء</option>
											<option value="wednesday">الأربعاء</option>
											<option value="thursday">الخميس</option>
										</select>
										<select id="et-project-task-priority" class="et-select">
											<option value="medium" selected>أولوية متوسطة</option>
											<option value="low">أولوية عادية</option>
											<option value="high">أولوية عالية</option>
											<option value="critical">أولوية حرجة</option>
										</select>
									</div>
									<input type="date" id="et-project-task-due" class="et-select" style="margin-bottom:10px;" title="تاريخ الاستحقاق (اختياري)">

									<div id="et-project-task-members"></div>
									<button type="button" id="et-project-task-add-member" class="et-view-toggle-btn" style="margin:6px 0 12px;">+ إضافة موظف مشارك</button>

									<div id="et-project-task-msg" class="et-inline-msg" hidden></div>
									<button type="button" id="et-project-task-submit" class="et-submit-btn">➕ إنشاء المهمة</button>
								</div>
							</div>

							<div class="et-project-link-form">
								<div>
									<label>ربط مهمة موجودة</label>
									<div style="position:relative;">
										<input type="text" id="et-project-link-task-input" class="et-project-link-task" placeholder="اكتب عنوان المهمة" autocomplete="off">
										<input type="hidden" id="et-project-link-task-id">
										<ul id="et-project-link-task-results" class="et-search-results"></ul>
									</div>
								</div>
								<div>
									<label>الترتيب (اختياري)</label>
									<input type="number" id="et-project-link-order" class="et-project-link-order" min="1">
								</div>
								<button type="button" id="et-project-link-submit">🗺️ ربط بالمشروع</button>
							</div>
						</div>
					</div>
					</div>
				</div>
			</div>

			<div class="et-att-modal-overlay" id="et-att-history-modal" hidden>
				<div class="et-att-modal" style="max-width:560px;">
					<div class="et-att-modal-head">
						<b id="et-att-history-modal-title">📄 سجل حضور الموظف</b>
						<button type="button" id="et-att-history-modal-close">✕</button>
					</div>
					<div class="et-att-modal-body">
						<div id="et-att-history-modal-loading" class="et-empty">جارِ التحميل…</div>
						<div id="et-att-history-modal-empty" class="et-empty" hidden>لا يوجد سجل حضور بعد.</div>
						<div id="et-att-history-modal-list"></div>
					</div>
				</div>
			</div>

			<div class="et-att-modal-overlay" id="et-att-edit-modal" hidden>
				<div class="et-att-modal">
					<div class="et-att-modal-head">
						<b>✏️ تعديل الحضور</b>
						<button type="button" id="et-att-modal-close">✕</button>
					</div>
					<div class="et-att-modal-body">
						<div id="et-att-modal-employee" class="et-sub" style="font-weight:700;color:var(--et-navy);"></div>
						<div id="et-att-modal-date" class="et-sub" style="margin-bottom:8px;"></div>
						<div id="et-att-modal-current" class="et-sub" style="margin-bottom:10px;"></div>

						<label class="et-label" style="margin-top:6px;">الحالة الجديدة <span class="et-req">*</span></label>
						<select id="et-att-modal-status" class="et-select">
							<option value="present">🟢 حاضر</option>
							<option value="late">🟡 متأخر</option>
							<option value="absent">🔴 غائب</option>
						</select>

						<div id="et-att-modal-times" class="et-grid-2">
							<div><label class="et-label">وقت الحضور</label><input type="time" id="et-att-modal-checkin" class="et-select"></div>
							<div><label class="et-label">وقت الانصراف</label><input type="time" id="et-att-modal-checkout" class="et-select"></div>
						</div>

						<label class="et-label">سبب التعديل <span class="et-req">*</span></label>
						<textarea id="et-att-modal-reason" class="et-textarea" rows="2" placeholder="إجباري — مثال: تعذّر على الموظف تسجيل الحضور بسبب مشكلة تقنية في النظام."></textarea>

						<label class="et-label">ملاحظات (اختياري)</label>
						<textarea id="et-att-modal-notes" class="et-textarea" rows="2"></textarea>

						<div id="et-att-modal-msg" class="et-inline-msg" hidden style="margin-top:8px;"></div>
						<button type="button" class="et-submit-btn" id="et-att-modal-save" style="margin-top:12px;">حفظ التعديل</button>
					</div>
				</div>
			</div>
		</div>
		<?php
		$this->print_assets_once();
		return ob_get_clean();
	}

	/** طباعة CSS/JS مضمّنة مباشرة (ملف واحد شامل بلا أصول خارجية) — تُطبع مرة واحدة فقط بالصفحة */
	private function print_assets_once() {
		static $printed = false;
		if ( $printed ) return;
		$printed = true;
		?>
		<style id="et-frontend-style"><?php echo $this->css(); ?></style>
		<script id="et-frontend-script"><?php echo $this->js(); ?></script>
		<?php
	}

	private function css() {
		return <<<CSS
#et-app{--et-navy:#3C3191;--et-navy-light:#4E42B8;--et-gold:#6488C9;--et-gold-light:#9AB6E0;--et-bg:#F5F6F8;--et-surface:#fff;--et-ink:#1B2532;--et-muted:#6B7684;--et-line:#E4E7EC;--et-danger:#D6483F;--et-danger-bg:#fde8e8;--et-success:#1F9D7C;--et-success-bg:#e6f6ec;--et-warn:#B06A00;--et-warn-bg:#fff3e0;--et-radius:16px;transition:background-color .2s,color .2s;
font-family:'Tajawal','Cairo',system-ui,-apple-system,sans-serif;max-width:560px;margin:24px auto;padding:0 16px;color:var(--et-ink);transition:max-width .2s;}
#et-app.et-wide{max-width:1040px;}
#et-app *{box-sizing:border-box;}
#et-app .et-card{background:var(--et-surface);border:1px solid var(--et-line);border-radius:var(--et-radius);padding:28px 24px;box-shadow:0 1px 3px rgba(60,49,145,.06),0 8px 24px rgba(60,49,145,.04);position:relative;overflow:hidden;}
#et-app .et-card::before{content:"";position:absolute;top:0;right:0;left:0;height:4px;background:linear-gradient(90deg,var(--et-navy),var(--et-gold));}
#et-app .et-badge-top{display:inline-block;font-family:'Cairo',sans-serif;font-weight:700;font-size:12px;letter-spacing:.5px;color:var(--et-navy);background:rgba(100,140,201,.12);border:1px solid rgba(100,140,201,.35);padding:4px 12px;border-radius:999px;margin-bottom:14px;}
#et-app .et-title{font-family:'Cairo',sans-serif;font-weight:700;font-size:22px;margin:0 0 6px;color:var(--et-navy);}
#et-app .et-subtitle{font-size:14px;color:var(--et-muted);margin:0 0 20px;line-height:1.7;}
#et-app .et-search-wrap{position:relative;}
#et-app .et-search-icon{position:absolute;right:14px;top:13px;opacity:.5;font-size:14px;}
#et-app .et-search-input{width:100%;padding:12px 40px 12px 14px;border:1.5px solid var(--et-line);border-radius:10px;font-size:15px;font-family:inherit;background:var(--et-bg);transition:border-color .15s;}
#et-app .et-search-input:focus{outline:none;border-color:var(--et-navy);background:var(--et-surface);}
#et-app .et-search-results{list-style:none;margin:8px 0 0;padding:0;max-height:260px;overflow-y:auto;border-radius:10px;}
#et-admin-filter-employee-results,#et-admin-add-employee-results,#et-admin-sent-filter-employee-results,#et-project-link-task-results,.et-search-results--overlay{position:absolute;top:100%;right:0;left:0;background:var(--et-surface);z-index:20;box-shadow:0 6px 18px rgba(0,0,0,.12);}
#et-app .et-search-results:not(:empty){border:1px solid var(--et-line);}
#et-app .et-search-results li{padding:11px 14px;cursor:pointer;font-size:14px;border-bottom:1px solid var(--et-line);display:flex;justify-content:space-between;align-items:center;}
#et-app .et-search-results li:last-child{border-bottom:none;}
#et-app .et-search-results li:hover,#et-app .et-search-results li.et-active{background:var(--et-bg);}
#et-app .et-search-results li span.dept{font-size:12px;color:var(--et-muted);}
#et-app .et-greeting-row{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
#et-app .et-streak-badge{font-family:'Cairo',sans-serif;font-weight:700;font-size:13px;background:linear-gradient(135deg,var(--et-gold-light),var(--et-gold));color:#1F2A66;padding:6px 12px;border-radius:999px;white-space:nowrap;}
#et-app .et-link-back{background:none;border:none;color:var(--et-navy);font-family:inherit;font-size:13px;cursor:pointer;padding:0;margin-bottom:14px;text-decoration:underline;text-underline-offset:3px;}
#et-app .et-label{display:block;font-size:13px;font-weight:700;color:var(--et-navy);margin:16px 0 6px;font-family:'Cairo',sans-serif;}
#et-app .et-req{color:var(--et-danger);}
#et-app .et-textarea,#et-app .et-select{width:100%;padding:11px 13px;border:1.5px solid var(--et-line);border-radius:10px;font-size:14px;font-family:inherit;resize:vertical;background:var(--et-surface);transition:border-color .15s;}
#et-app .et-textarea:focus,#et-app .et-select:focus{outline:none;border-color:var(--et-navy);}
#et-app .et-radio-row{display:flex;gap:18px;margin-top:4px;}
#et-app .et-radio{display:flex;align-items:center;gap:6px;font-size:14px;cursor:pointer;}
#et-app .et-subfields{margin-top:6px;padding:14px;background:var(--et-bg);border-radius:12px;border:1px dashed var(--et-line);}
#et-app .et-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
#et-app .et-file{width:100%;font-size:13px;padding:8px;border:1.5px dashed var(--et-line);border-radius:10px;background:var(--et-bg);}
#et-app .et-file-hint{font-size:11.5px;color:var(--et-muted);margin:0 0 6px;line-height:1.6;}
#et-app .et-file-list{font-size:12px;color:var(--et-muted);margin-top:8px;display:flex;flex-direction:column;gap:6px;}
#et-app .et-file-chip{display:flex;align-items:center;justify-content:space-between;gap:8px;background:var(--et-bg);border:1px solid var(--et-line);border-radius:8px;padding:7px 10px;}
#et-app .et-file-chip span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
#et-app .et-file-chip button{flex:none;background:none;border:none;color:var(--et-danger);font-size:16px;line-height:1;cursor:pointer;padding:0 2px;}
#et-app .et-submit-btn{width:100%;margin-top:22px;padding:14px;background:var(--et-navy);color:#fff;border:none;border-radius:12px;font-family:'Cairo',sans-serif;font-weight:700;font-size:15px;cursor:pointer;transition:background .15s,transform .1s;}
#et-app .et-submit-btn:hover{background:var(--et-navy-light);}
#et-app .et-submit-btn:active{transform:scale(.99);}
#et-app .et-submit-btn:disabled{opacity:.6;cursor:not-allowed;}
#et-app .et-inline-msg{margin-top:14px;padding:10px 14px;border-radius:10px;font-size:13px;line-height:1.6;}
#et-app .et-inline-msg--error{background:rgba(214,72,63,.08);color:var(--et-danger);border:1px solid rgba(214,72,63,.25);}
#et-app .et-inline-msg--info{background:rgba(31,157,124,.08);color:var(--et-success);border:1px solid rgba(31,157,124,.25);}
#et-app .et-inline-msg--success{background:rgba(31,157,124,.08);color:var(--et-success);border:1px solid rgba(31,157,124,.25);}
#et-app .et-card--success{text-align:center;}
#et-app .et-success-icon{font-size:44px;margin-bottom:8px;}
#et-app .et-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:16px 0 18px;border-bottom:1px solid var(--et-line);}
#et-app .et-tab{flex:1 1 110px;min-width:110px;background:none;border:none;border-bottom:2px solid transparent;padding:10px 8px;font-family:'Cairo',sans-serif;font-weight:700;font-size:13px;color:var(--et-muted);cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;}
#et-app .et-tab--active{color:var(--et-navy);border-bottom-color:var(--et-navy);}
#et-app .et-tab-count{background:var(--et-gold);color:#fff;font-size:11px;min-width:18px;height:18px;line-height:18px;border-radius:999px;padding:0 5px;display:inline-block;}
#et-app .et-tasks-heading{font-family:'Cairo',sans-serif;font-weight:700;font-size:13px;color:var(--et-navy);margin:14px 0 8px;}
#et-app .et-tasks-heading:first-child{margin-top:0;}
#et-app .et-tasks-list{list-style:none;margin:0 0 6px;padding:0;}
#et-app .et-task-item{display:flex;align-items:flex-start;gap:10px;padding:12px;border:1px solid var(--et-line);border-radius:10px;margin-bottom:8px;background:var(--et-bg);}
#et-app .et-task-item input[type=checkbox]{width:19px;height:19px;margin-top:1px;accent-color:var(--et-navy);cursor:pointer;flex-shrink:0;}
#et-app .et-task-body{flex:1;}
#et-app .et-task-title{font-size:14px;font-weight:700;color:var(--et-ink);}
#et-app .et-task-desc{font-size:12.5px;color:var(--et-muted);margin-top:3px;line-height:1.6;}
#et-app .et-task-item--done{opacity:.6;}
#et-app .et-task-item--done .et-task-title{text-decoration:line-through;}
#et-app .et-task-progress-wrap{margin-top:8px;display:flex;align-items:center;gap:8px;}
#et-app .et-task-progress-bar{flex:1;height:7px;border-radius:99px;background:#eef0f2;overflow:hidden;}
#et-app .et-task-progress-fill{height:100%;border-radius:99px;background:var(--et-navy);transition:width .25s;}
#et-app .et-task-progress-label{font-size:11px;font-weight:700;color:var(--et-navy);min-width:32px;text-align:left;}
#et-app .et-task-latest{font-size:12px;color:var(--et-muted);margin-top:6px;background:var(--et-surface);border:1px solid var(--et-line);border-radius:8px;padding:7px 9px;line-height:1.6;}
#et-app .et-task-latest b{color:var(--et-navy);}
#et-app .et-task-latest .et-task-latest-flag{color:#b3261e;font-weight:700;}
#et-app .et-task-update-toggle{margin-top:8px;background:none;border:1.5px dashed var(--et-line);color:var(--et-navy);border-radius:8px;padding:6px 10px;font-size:12px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}
#et-app .et-task-update-form{margin-top:10px;border-top:1px dashed var(--et-line);padding-top:10px;}
#et-app .et-task-update-form label{display:block;font-size:11.5px;color:var(--et-muted);margin:8px 0 4px;}
#et-app .et-task-update-form textarea{width:100%;padding:8px 10px;border:1.5px solid var(--et-line);border-radius:8px;font-size:12.5px;font-family:inherit;resize:vertical;min-height:50px;box-sizing:border-box;}
#et-app .et-task-update-form input[type=range]{width:100%;accent-color:var(--et-navy);}
#et-app .et-work-status-select{width:100%;padding:8px 10px;border:1.5px solid var(--et-line);border-radius:8px;font-size:12.5px;font-family:inherit;background:var(--et-surface);}
#et-app .et-work-status-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:10.5px;font-weight:700;margin-bottom:5px;background:#eef0f2;color:var(--et-muted);}
#et-app .et-work-status-badge--started,
#et-app .et-work-status-badge--in_progress,
#et-app .et-work-status-badge--partial{background:#e8ecf9;color:var(--et-navy);}
#et-app .et-work-status-badge--done_part{background:#e6f6ec;color:#1a7a41;}
#et-app .et-work-status-badge--need_help,
#et-app .et-work-status-badge--waiting_person,
#et-app .et-work-status-badge--waiting_admin{background:#fff3e0;color:#b06a00;}
#et-app .et-work-status-badge--problem{background:#fde8e8;color:#b3261e;}
#et-app .et-task-update-checkbox-row{display:flex;align-items:center;gap:6px;margin-top:8px;font-size:12.5px;}
#et-app .et-task-update-checkbox-row input{width:16px;height:16px;accent-color:var(--et-navy);}
#et-app .et-task-update-submit{margin-top:10px;width:100%;padding:9px;background:var(--et-navy);color:#fff;border:none;border-radius:8px;font-size:12.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}
#et-app .et-task-update-msg{font-size:11.5px;margin-top:6px;}
#et-app .et-task-timeline-toggle{margin-top:6px;background:none;border:none;color:var(--et-muted);font-size:11px;text-decoration:underline;cursor:pointer;padding:0;font-family:inherit;}
#et-app .et-task-timeline{margin-top:8px;border-inline-start:2px solid var(--et-line);padding-inline-start:10px;}
#et-app .et-task-timeline-item{font-size:11.5px;color:var(--et-muted);margin-bottom:8px;line-height:1.6;}
#et-app .et-task-timeline-item b{color:var(--et-ink);}
#et-app .et-team-pill{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:#eef2ff;color:#3b4ea8;}
#et-app .et-team-members{margin-top:9px;background:var(--et-surface);border:1px solid var(--et-line);border-radius:9px;padding:8px 10px;}
#et-app .et-team-member-row{display:flex;align-items:center;gap:8px;padding:4px 0;font-size:11.5px;}
#et-app .et-team-member-row--you .et-team-member-name{font-weight:700;color:var(--et-navy);}
#et-app .et-team-member-name{width:110px;flex-shrink:0;color:var(--et-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
#et-app .et-team-member-bar{flex:1;height:6px;border-radius:99px;background:#eef0f2;overflow:hidden;}
#et-app .et-team-member-bar-fill{height:100%;border-radius:99px;background:#7a89c9;}
#et-app .et-team-member-row--you .et-team-member-bar-fill{background:var(--et-navy);}
#et-app .et-team-member-pct{width:34px;flex-shrink:0;text-align:left;font-weight:700;color:var(--et-ink);}
#et-app .et-admin-members-box{margin-top:9px;background:var(--et-surface);border:1px solid var(--et-line);border-radius:9px;padding:9px 10px;}
#et-app .et-admin-member-row{display:flex;align-items:center;gap:8px;padding:5px 0;font-size:12px;}
#et-app .et-admin-member-name{width:130px;flex-shrink:0;color:var(--et-ink);font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
#et-app .et-admin-member-role{color:var(--et-muted);font-weight:400;font-size:10.5px;display:block;}
#et-app .et-admin-member-bar{flex:1;height:6px;border-radius:99px;background:#eef0f2;overflow:hidden;}
#et-app .et-admin-member-bar-fill{height:100%;border-radius:99px;background:#7a89c9;}
#et-app .et-admin-member-pct{width:34px;flex-shrink:0;text-align:left;font-weight:700;font-size:11.5px;}
#et-app .et-admin-member-remove{background:none;border:none;color:#b3261e;cursor:pointer;font-size:14px;padding:0 2px;line-height:1;flex-shrink:0;}
#et-app .et-admin-add-member-form{margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;position:relative;}
#et-app .et-admin-add-member-form input[type=text]{padding:6px 9px;border:1.5px solid var(--et-line);border-radius:7px;font-size:11.5px;font-family:inherit;}
#et-app .et-admin-add-member-form .et-admin-add-member-name{width:140px;}
#et-app .et-admin-add-member-form .et-admin-add-member-role{width:120px;}
#et-app .et-admin-add-member-form button{padding:6px 12px;background:var(--et-navy);color:#fff;border:none;border-radius:7px;font-size:11.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}
#et-app .et-admin-add-member-toggle{margin-top:8px;background:none;border:1.5px dashed var(--et-line);color:var(--et-navy);border-radius:8px;padding:5px 10px;font-size:11.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}
#et-app .et-dash-counts{display:grid;grid-template-columns:repeat(auto-fit,minmax(90px,1fr));gap:8px;margin-bottom:18px;}
#et-app .et-dash-grid{display:grid;grid-template-columns:1fr;gap:0 22px;}
#et-app.et-wide .et-dash-grid{grid-template-columns:1fr 1fr;}
#et-app .et-dash-count-card{background:var(--et-surface);border:1px solid var(--et-line);border-radius:10px;padding:12px 8px;text-align:center;}
#et-app .et-dash-count-card--blue{border-color:#c3cdf0;background:#f3f5ff;}
#et-app .et-dash-count-card--red{border-color:#f3c6c6;background:#fdf1f1;}
#et-app .et-dash-count-card--orange{border-color:#f3ddb0;background:#fff8ec;}
#et-app .et-dash-count-card--green{border-color:#bfe3cc;background:#f0faf3;}
#et-app .et-dash-count-num{font-family:'Cairo',sans-serif;font-weight:800;font-size:22px;color:var(--et-navy);}
#et-app .et-dash-count-label{font-size:10.5px;color:var(--et-muted);margin-top:2px;}
#et-app .et-dash-section{margin-bottom:22px;}
#et-app .et-dash-section-title{font-family:'Cairo',sans-serif;font-weight:700;font-size:14px;color:var(--et-navy);margin-bottom:10px;}
#et-app .et-dash-now-row{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid var(--et-line);border-radius:9px;margin-bottom:6px;background:var(--et-bg);flex-wrap:wrap;}
#et-app .et-dash-now-name{font-weight:700;font-size:12px;width:90px;flex-shrink:0;color:var(--et-navy);}
#et-app .et-dash-now-task{font-size:11.5px;color:var(--et-muted);flex:1;min-width:120px;}
#et-app .et-dash-now-bar{width:80px;height:6px;border-radius:99px;background:#eef0f2;overflow:hidden;flex-shrink:0;}
#et-app .et-dash-now-bar-fill{height:100%;border-radius:99px;background:var(--et-navy);}
#et-app .et-dash-now-pct{font-size:11px;font-weight:700;width:36px;flex-shrink:0;text-align:left;}
#et-app .et-dash-problem-row{border:1px solid #f3c6c6;background:#fdf1f1;border-radius:9px;padding:9px 11px;margin-bottom:6px;cursor:pointer;}
#et-app .et-dash-problem-title{font-weight:700;font-size:12px;color:#b3261e;}
#et-app .et-dash-problem-desc{font-size:11.5px;color:var(--et-muted);margin-top:3px;}
#et-app .et-dash-project-row{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid var(--et-line);border-radius:9px;margin-bottom:6px;cursor:pointer;background:var(--et-bg);}
#et-app .et-dash-project-title{font-weight:700;font-size:12px;flex:1;color:var(--et-ink);}
#et-app .et-dash-timeline{border-inline-start:2px solid var(--et-line);padding-inline-start:12px;}
#et-app .et-dash-timeline-row{display:flex;gap:8px;margin-bottom:9px;font-size:11.5px;}
#et-app .et-dash-timeline-time{color:var(--et-muted);font-weight:700;flex-shrink:0;width:38px;}
#et-app .et-dash-timeline-text{color:var(--et-ink);}
#et-app .et-dash-timeline-text b{color:var(--et-navy);}

/* شارات التأخير (urgency) */
#et-app .et-urgency-badge{display:inline-block;padding:3px 9px;border-radius:999px;font-size:10.5px;font-weight:700;margin-top:6px;}
#et-app .et-urgency-badge--overdue{background:#fde8e8;color:#b3261e;}
#et-app .et-urgency-badge--today{background:#fff3e0;color:#b06a00;}
#et-app .et-urgency-badge--soon{background:#fff8ec;color:#8a6d00;}
#et-app .et-urgency-badge--normal{background:#eef0f2;color:var(--et-muted);}

/* حالة "مراجعة" + زر الاعتماد */
#et-app .et-review-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:10.5px;font-weight:700;background:#eef2ff;color:#3b4ea8;margin-top:6px;}
#et-app .et-approve-btn{margin-top:8px;width:100%;padding:9px;background:#1a7a41;color:#fff;border:none;border-radius:8px;font-size:12.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}

/* صف الأزرار المضغوط (Checklist/مرفقات/مساعدة) — ينظّم كل التفاصيل الإضافية بمكان واحد بدل تكديسها مفتوحة */
#et-app .et-extras-row{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;}
#et-app .et-extras-toggle{background:var(--et-surface);border:1.5px solid var(--et-line);color:var(--et-muted);border-radius:999px;padding:5px 12px;font-size:11px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;transition:border-color .15s,color .15s;}
#et-app .et-extras-toggle:hover{border-color:var(--et-navy);color:var(--et-navy);}
#et-app .et-extras-toggle--warn{border-color:#f3ddb0;color:#b06a00;}
#et-app.et-dark .et-extras-toggle--warn{border-color:#4a3f22;color:var(--et-warn);}

/* Checklist فرعي */
#et-app .et-checklist{margin-top:8px;background:var(--et-surface);border:1px solid var(--et-line);border-radius:9px;padding:9px 10px;}
#et-app .et-checklist-item{display:flex;align-items:center;gap:7px;padding:3px 0;font-size:12px;}
#et-app .et-checklist-item input[type=checkbox]{width:15px;height:15px;accent-color:var(--et-navy);cursor:pointer;flex-shrink:0;}
#et-app .et-checklist-item--done span{text-decoration:line-through;color:var(--et-muted);}
#et-app .et-checklist-add-row{display:flex;gap:6px;margin-top:6px;}
#et-app .et-checklist-add-row input{flex:1;padding:6px 9px;border:1.5px solid var(--et-line);border-radius:7px;font-size:11.5px;font-family:inherit;}
#et-app .et-checklist-add-row button{padding:6px 10px;background:var(--et-navy);color:#fff;border:none;border-radius:7px;font-size:11px;font-weight:700;cursor:pointer;font-family:'Cairo',sans-serif;}

/* مرفقات المهمة */
#et-app .et-task-attachments{margin-top:8px;background:var(--et-surface);border:1px solid var(--et-line);border-radius:9px;padding:9px 10px;}
#et-app .et-task-attachment-row{display:flex;align-items:center;gap:6px;padding:3px 0;font-size:12px;}
#et-app .et-task-attachment-row a{color:var(--et-navy);text-decoration:underline;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
#et-app .et-attachment-add-row{display:flex;gap:6px;margin-top:6px;flex-wrap:wrap;}
#et-app .et-attachment-add-row input{flex:1;min-width:90px;padding:6px 9px;border:1.5px solid var(--et-line);border-radius:7px;font-size:11.5px;font-family:inherit;}
#et-app .et-attachment-add-row button{padding:6px 10px;background:var(--et-navy);color:#fff;border:none;border-radius:7px;font-size:11px;font-weight:700;cursor:pointer;font-family:'Cairo',sans-serif;}

/* طلب مساعدة موجّه */
#et-app .et-help-form{margin-top:8px;background:#fff8ec;border:1px solid #f3ddb0;border-radius:9px;padding:9px 10px;}
#et-app .et-help-form label{display:block;font-size:11px;color:var(--et-muted);margin:6px 0 3px;}
#et-app .et-help-form select,#et-app .et-help-form textarea,#et-app .et-help-form input{width:100%;padding:7px 9px;border:1.5px solid var(--et-line);border-radius:7px;font-size:12px;font-family:inherit;box-sizing:border-box;}
#et-app .et-help-form button{margin-top:8px;padding:7px 12px;background:#b06a00;color:#fff;border:none;border-radius:7px;font-size:11.5px;font-weight:700;cursor:pointer;font-family:'Cairo',sans-serif;}
#et-app .et-help-pending{margin-top:8px;background:#fff8ec;border:1px solid #f3ddb0;border-radius:9px;padding:8px 10px;font-size:11.5px;color:#8a6d00;}
#et-app .et-help-pending-row{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:3px 0;}
#et-app .et-help-pending-row button{background:none;border:1px solid #f3ddb0;color:#b06a00;border-radius:6px;padding:3px 8px;font-size:10.5px;cursor:pointer;font-family:'Cairo',sans-serif;}

/* مركز الإشعارات */
#et-app .et-notif-bell{position:relative;background:none;border:1.5px solid var(--et-line);border-radius:10px;width:38px;height:38px;font-size:17px;cursor:pointer;flex-shrink:0;}
#et-app .et-notif-badge{position:absolute;top:-4px;left:-4px;background:#b3261e;color:#fff;font-size:10px;font-weight:700;border-radius:999px;min-width:16px;height:16px;display:flex;align-items:center;justify-content:center;padding:0 3px;}
#et-app .et-notif-panel{position:absolute;top:46px;left:0;width:290px;max-height:360px;overflow-y:auto;background:var(--et-surface);border:1px solid var(--et-line);border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:50;padding:10px;}
#et-app .et-notif-panel-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;}
#et-app .et-notif-panel-head button{background:none;border:none;color:var(--et-navy);font-size:11px;cursor:pointer;font-family:'Cairo',sans-serif;}
#et-app .et-notif-item{padding:8px 6px;border-bottom:1px solid var(--et-line);font-size:11.5px;line-height:1.6;}
#et-app .et-notif-item:last-child{border-bottom:none;}
#et-app .et-notif-item--unread{background:#f6f8ff;border-radius:7px;}
#et-app .et-notif-item-date{color:var(--et-muted);font-size:10px;margin-top:2px;}

/* سجل التدقيق العام */
#et-app .et-audit-item{display:flex;gap:8px;padding:8px 0;border-bottom:1px solid var(--et-line);font-size:12px;}
#et-app .et-audit-time{color:var(--et-muted);flex-shrink:0;width:110px;}

/* نظام "الإجازات والاستئذانات" */
#et-app .et-leave-balance-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:6px;}
#et-app .et-leave-balance-card{background:var(--et-surface);border:1px solid var(--et-line);border-radius:12px;padding:14px 10px;text-align:center;}
#et-app .et-leave-balance-num{font-family:'Cairo',sans-serif;font-weight:800;font-size:22px;color:var(--et-navy);}
#et-app .et-leave-balance-label{font-size:11.5px;color:var(--et-muted);margin-top:4px;}
@media (max-width:480px){ #et-app .et-leave-balance-cards{grid-template-columns:1fr;} }

/* صفحة الفريق */
#et-app .et-team-grid{display:grid;grid-template-columns:1fr;gap:10px;}
#et-app.et-wide .et-team-grid{grid-template-columns:repeat(auto-fill,minmax(260px,1fr));}
#et-app .et-team-card{background:var(--et-surface);border:1px solid var(--et-line);border-radius:12px;padding:14px;margin-bottom:0;}
#et-app .et-team-card-head{display:flex;justify-content:space-between;align-items:center;}
#et-app .et-team-card-name{font-family:'Cairo',sans-serif;font-weight:700;font-size:14px;color:var(--et-navy);}
#et-app .et-team-card-stats{display:flex;gap:14px;margin-top:8px;font-size:11.5px;color:var(--et-muted);}
#et-app .et-team-card-stats b{color:var(--et-ink);}

/* الوضع الداكن — يغطي كل السطوح (البطاقات/الشارات الملوّنة) عبر متغيرات CSS بدل الألوان الثابتة،
   حتى تنسجم كل الميزات الجديدة (Kanban، الإشعارات، Checklist، المرفقات، طلبات المساعدة...) بصريًا معًا */
#et-app.et-dark{
	--et-bg:#161922; --et-surface:#1f232d; --et-ink:#eceef2; --et-muted:#9aa1b0;
	--et-navy:#8fa3ff; --et-navy-light:#a6b7ff; --et-gold:#8fb0e6; --et-gold-light:#b7cdef;
	--et-line:#333947; --et-danger:#ff8a80; --et-danger-bg:#3a2226; --et-success:#7fe3b4; --et-success-bg:#1d3327;
	--et-warn:#f2c368; --et-warn-bg:#3a3020;
	background:#0f1117;
}
#et-app.et-dark .et-card{box-shadow:0 1px 3px rgba(0,0,0,.3),0 8px 24px rgba(0,0,0,.25);}
#et-app.et-dark .et-badge-top{background:rgba(143,164,255,.14);border-color:rgba(143,164,255,.35);}
#et-app.et-dark .et-search-input,
#et-app.et-dark .et-textarea,
#et-app.et-dark .et-select,
#et-app.et-dark input[type=text],
#et-app.et-dark input[type=date],
#et-app.et-dark input[type=month],
#et-app.et-dark select,
#et-app.et-dark textarea{background:var(--et-surface);color:var(--et-ink);border-color:var(--et-line);}
#et-app.et-dark .et-search-input:focus{background:var(--et-surface);}
#et-app.et-dark .et-tab{color:var(--et-muted);}
#et-app.et-dark .et-tab--active{color:var(--et-navy);}
#et-app.et-dark .et-priority-pill,
#et-app.et-dark .et-work-status-badge,
#et-app.et-dark .et-perf-badge,
#et-app.et-dark .et-team-pill,
#et-app.et-dark .et-notif-badge{filter:brightness(.92) saturate(1.1);}
#et-app.et-dark .et-perf-badge--green,#et-app.et-dark .et-work-status-badge--done_part{background:var(--et-success-bg);color:var(--et-success);}
#et-app.et-dark .et-perf-badge--orange,
#et-app.et-dark .et-work-status-badge--need_help,
#et-app.et-dark .et-work-status-badge--waiting_person,
#et-app.et-dark .et-work-status-badge--waiting_admin,
#et-app.et-dark .et-urgency-badge--today,
#et-app.et-dark .et-urgency-badge--soon{background:var(--et-warn-bg);color:var(--et-warn);}
#et-app.et-dark .et-perf-badge--red,
#et-app.et-dark .et-work-status-badge--problem,
#et-app.et-dark .et-urgency-badge--overdue,
#et-app.et-dark .et-dash-count-card--red,
#et-app.et-dark .et-dash-problem-row{background:var(--et-danger-bg);color:var(--et-danger);border-color:transparent;}
#et-app.et-dark .et-dash-problem-title{color:var(--et-danger);}
#et-app.et-dark .et-perf-badge--gray,#et-app.et-dark .et-urgency-badge--normal{background:#2a2e39;color:var(--et-muted);}
#et-app.et-dark .et-work-status-badge--started,
#et-app.et-dark .et-work-status-badge--in_progress,
#et-app.et-dark .et-work-status-badge--partial,
#et-app.et-dark .et-review-badge,
#et-app.et-dark .et-project-badge-inline,
#et-app.et-dark .et-team-pill,
#et-app.et-dark .et-dash-count-card--blue{background:rgba(143,164,255,.14);color:var(--et-navy-light);}
#et-app.et-dark .et-dash-count-card--green{background:var(--et-success-bg);}
#et-app.et-dark .et-dash-count-card--orange{background:var(--et-warn-bg);}
#et-app.et-dark .et-perf-bar,#et-app.et-dark .et-task-progress-bar,#et-app.et-dark .et-team-member-bar,
#et-app.et-dark .et-admin-member-bar,#et-app.et-dark .et-dash-now-bar{background:#2a2e39;}
#et-app.et-dark .et-help-form,#et-app.et-dark .et-help-pending{background:var(--et-warn-bg);border-color:#4a3f22;}
#et-app.et-dark .et-help-pending{color:var(--et-warn);}
#et-app.et-dark .et-help-pending-row button{border-color:#4a3f22;color:var(--et-warn);}
#et-app.et-dark .et-kanban-col{background:#1a1d26;}
#et-app.et-dark .et-kanban-card{background:var(--et-surface);border-color:var(--et-line);}
#et-app.et-dark .et-kanban-col--dragover{outline-color:var(--et-navy);}
#et-app.et-dark #et-admin-filter-employee-results,
#et-app.et-dark #et-admin-add-employee-results{background:var(--et-surface);}
#et-app.et-dark .et-chain-node,#et-app.et-dark .et-project-card{background:var(--et-surface);border-color:var(--et-line);}
#et-app.et-dark .et-view-toggle-btn{background:var(--et-surface);color:var(--et-muted);border-color:var(--et-line);}
#et-app.et-dark .et-view-toggle-btn--active{background:var(--et-navy);color:#12141a;border-color:var(--et-navy);}
#et-app .et-dark-toggle{background:none;border:1.5px solid var(--et-line);border-radius:10px;width:38px;height:38px;font-size:16px;cursor:pointer;flex-shrink:0;}

/* بحث عام بالهيدر */
#et-app .et-header-search{flex:1;min-width:120px;padding:9px 12px;border:1.5px solid var(--et-line);border-radius:9px;font-size:12.5px;font-family:inherit;}
#et-app .et-admin-header-tools{display:flex;gap:8px;align-items:center;justify-content:flex-end;margin-bottom:10px;}

/* تبديل قائمة/Kanban */
/* هيكل الإدارة الجانبي (Sidebar) — يستبدل شريط التبويبات الأفقي المزدحم بـ8 تبويبات بقائمة تنقّل رأسية،
   مطابقًا لبنية workflow-app.html: شريط جانبي ثابت + محتوى رئيسي بجانبه بدل تكديس كل شي عموديًا */
#et-app #et-view-admin{padding:0;overflow:hidden;}
#et-app #et-admin-back{margin:24px 24px 0;}
#et-app #et-admin-login-box{padding:0 24px 24px;}
#et-app .et-admin-shell{display:flex;align-items:stretch;min-height:560px;}
#et-app .et-admin-sidebar{flex:0 0 220px;background:var(--et-navy);color:#fff;display:flex;flex-direction:column;padding:20px 14px;border-radius:var(--et-radius) 0 0 var(--et-radius);}
#et-app .et-admin-sidebar-brand{font-family:'Cairo',sans-serif;font-weight:800;font-size:15px;padding:6px 10px 18px;border-bottom:1px solid rgba(255,255,255,.14);margin-bottom:12px;}
#et-app .et-admin-nav{display:flex;flex-direction:column;gap:3px;flex:1;}
#et-app .et-admin-nav .et-tab{flex:none;width:100%;justify-content:flex-start;flex-direction:row-reverse;color:rgba(255,255,255,.65);border-radius:9px;padding:10px 12px;font-size:13px;border-bottom:none;min-width:0;}
#et-app .et-admin-nav .et-tab span{flex:1;text-align:right;}
#et-app .et-admin-nav .et-tab:hover{background:rgba(255,255,255,.08);color:#fff;}
#et-app .et-admin-nav .et-tab--active{background:var(--et-gold);color:#1B2532;border-bottom:none;}
#et-app .et-admin-sidebar-logout{margin-top:14px;background:none;border:1.5px solid rgba(255,255,255,.25);color:rgba(255,255,255,.85);border-radius:9px;padding:9px 12px;font-size:12.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}
#et-app .et-admin-sidebar-logout:hover{border-color:#fff;color:#fff;}
#et-app .et-admin-main{flex:1;min-width:0;padding:24px;overflow-y:auto;max-height:calc(100vh - 100px);}
#et-app.et-dark .et-admin-sidebar{background:#12141a;}
@media (max-width:720px){
	#et-app .et-admin-shell{flex-direction:column;}
	#et-app .et-admin-sidebar{flex:none;flex-direction:row;flex-wrap:wrap;border-radius:var(--et-radius) var(--et-radius) 0 0;padding:12px;}
	/* شارة لوحة الإدارة (نص "🔐 لوحة الإدارة" الثابت) زخرفية بحتة فتُخفى بالجوال لتوفير المساحة —
	   لكن شارة لوحة الموظف تحمل اسمه وعدّاد أيامه المتتالية فتبقى ظاهرة، بتخطيط مضغوط بدل الإخفاء. */
	#et-admin-panel .et-admin-sidebar-brand{display:none;}
	#et-employee-shell .et-admin-sidebar-brand{flex:1 1 100%;padding:4px 10px 10px;margin-bottom:6px;font-size:13px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;border-bottom:1px solid rgba(255,255,255,.14);}
	#et-app .et-admin-nav{flex-direction:row;flex-wrap:wrap;flex:1;}
	#et-app .et-admin-nav .et-tab{width:auto;flex:1 1 auto;}
	#et-app .et-admin-sidebar-logout{margin-top:0;}
	#et-app .et-admin-main{padding:16px;max-height:none;}
}

#et-app .et-view-toggle{display:flex;gap:6px;margin-bottom:12px;}
#et-app .et-view-toggle-btn{padding:7px 14px;border:1.5px solid var(--et-line);background:var(--et-surface);border-radius:8px;font-size:12px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;color:var(--et-muted);}
#et-app .et-view-toggle-btn--active{background:var(--et-navy);color:#fff;border-color:var(--et-navy);}

/* لوحة Kanban */
#et-app .et-kanban-board{display:flex;gap:10px;overflow-x:auto;padding-bottom:8px;}
#et-app .et-kanban-col{flex:0 0 220px;background:#eceef2;border-radius:12px;padding:10px;min-height:120px;}
#et-app .et-kanban-col--dragover{outline:2px dashed var(--et-navy);outline-offset:-2px;}
#et-app .et-kanban-col-head{display:flex;justify-content:space-between;align-items:center;font-family:'Cairo',sans-serif;font-weight:700;font-size:12px;margin-bottom:9px;padding:0 2px;}
#et-app .et-kanban-col-count{background:var(--et-surface);border-radius:999px;padding:1px 8px;font-size:11px;color:var(--et-muted);}
#et-app .et-kanban-card{background:var(--et-surface);border:1px solid var(--et-line);border-radius:9px;padding:9px 10px;margin-bottom:8px;font-size:11.5px;cursor:grab;box-shadow:0 1px 2px rgba(0,0,0,.04);}
#et-app .et-kanban-card:active{cursor:grabbing;}
#et-app .et-kanban-card--dragging{opacity:.4;}
#et-app .et-kanban-card-title{font-weight:700;color:var(--et-ink);margin-bottom:4px;}
#et-app .et-kanban-card-meta{color:var(--et-muted);font-size:10.5px;display:flex;justify-content:space-between;}
#et-app .et-kanban-empty-hint{font-size:10.5px;color:var(--et-muted);text-align:center;padding:14px 4px;}

/* لوحة "مهامي" (الموظف) — أعمدة رأسية مبنية للمس بدل السحب والإفلات، مناسبة للجوال */
#et-app .et-my-board{display:flex;flex-direction:column;gap:16px;}
#et-app .et-my-board-section{background:#f3f4f6;border-radius:12px;padding:10px;}
#et-app.et-dark .et-my-board-section{background:#1a1d26;}
#et-app .et-my-board-head{display:flex;justify-content:space-between;align-items:center;font-family:'Cairo',sans-serif;font-weight:700;font-size:13px;margin-bottom:9px;padding:0 2px;}
#et-app .et-my-board-card{background:var(--et-surface);border:1px solid var(--et-line);border-radius:10px;padding:11px 12px;margin-bottom:8px;font-size:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);}
#et-app .et-my-board-card:last-child{margin-bottom:0;}
#et-app .et-my-board-action{margin-top:9px;width:100%;padding:9px;background:var(--et-navy);color:#fff;border:none;border-radius:8px;font-size:12.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}
#et-app .et-my-board-action--ghost{background:none;border:1.5px solid var(--et-line);color:var(--et-muted);margin-top:6px;}
#et-app .et-my-board-card{cursor:grab;user-select:none;}
#et-app .et-my-board-card--dragging{opacity:.55;cursor:grabbing;box-shadow:0 8px 22px rgba(0,0,0,.18);z-index:5;position:relative;}
#et-app .et-my-board-section{transition:outline-color .15s;outline:2px dashed transparent;outline-offset:-2px;}
#et-app .et-my-board-section--dragover{outline-color:var(--et-navy);background:#eef1fb;}
#et-app.et-dark .et-my-board-section--dragover{background:#1e2333;}



#et-app .et-project-card{border:1px solid var(--et-line);border-radius:12px;padding:14px;margin-bottom:12px;background:var(--et-bg);cursor:pointer;transition:box-shadow .15s;}
#et-app .et-project-card:hover{box-shadow:0 2px 10px rgba(0,0,0,.06);}
#et-app .et-project-card-title{font-family:'Cairo',sans-serif;font-weight:700;font-size:14.5px;color:var(--et-navy);}
#et-app .et-project-card-desc{font-size:12px;color:var(--et-muted);margin-top:4px;}
#et-app .et-project-card-meta{display:flex;align-items:center;gap:10px;margin-top:10px;font-size:11.5px;color:var(--et-muted);}
#et-app .et-project-new-form{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;}
#et-app .et-project-new-form input[type=text]{flex:1;min-width:160px;padding:9px 12px;border:1.5px solid var(--et-line);border-radius:8px;font-size:13px;font-family:inherit;}
#et-app .et-project-new-form button{padding:9px 16px;background:var(--et-navy);color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;white-space:nowrap;}
#et-app .et-project-back{background:none;border:none;color:var(--et-navy);font-size:13px;font-weight:700;cursor:pointer;padding:0;margin-bottom:12px;font-family:'Cairo',sans-serif;}
#et-app .et-project-detail-title{font-family:'Cairo',sans-serif;font-weight:800;font-size:17px;color:var(--et-navy);margin-bottom:4px;}
#et-app .et-project-detail-desc{font-size:12.5px;color:var(--et-muted);margin-bottom:16px;}
#et-app .et-chain{display:flex;flex-direction:column;align-items:stretch;}
#et-app .et-chain-node{border-radius:12px;padding:12px 14px;border:1.5px solid var(--et-line);background:var(--et-surface);position:relative;}
#et-app .et-chain-node--done{border-color:#1a7a41;background:#f2fbf5;}
#et-app .et-chain-node--in_progress{border-color:var(--et-navy);background:#f2f5fb;}
#et-app .et-chain-node--stuck{border-color:#b3261e;background:#fdf2f2;}
#et-app .et-chain-node--blocked{border-color:#c7cbd1;background:#f6f6f7;opacity:.85;}
#et-app .et-chain-node--not_started{border-color:var(--et-line);background:var(--et-surface);}
#et-app .et-chain-node-top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}
#et-app .et-chain-node-title{font-weight:700;font-size:13px;color:var(--et-ink);}
#et-app .et-chain-node-badge{font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;white-space:nowrap;}
#et-app .et-chain-node-badge--done{background:#e6f6ec;color:#1a7a41;}
#et-app .et-chain-node-badge--in_progress{background:#e8ecf9;color:var(--et-navy);}
#et-app .et-chain-node-badge--stuck{background:#fde8e8;color:#b3261e;}
#et-app .et-chain-node-badge--blocked{background:#eef0f2;color:var(--et-muted);}
#et-app .et-chain-node-badge--not_started{background:#f4f4f5;color:var(--et-muted);}
#et-app .et-chain-node-meta{font-size:11.5px;color:var(--et-muted);margin-top:5px;}
#et-app .et-chain-node-reason{font-size:11.5px;margin-top:6px;padding:6px 9px;border-radius:7px;background:rgba(179,38,30,.08);color:#b3261e;}
#et-app .et-chain-node--blocked .et-chain-node-reason{background:rgba(0,0,0,.04);color:var(--et-muted);}
#et-app .et-chain-arrow{text-align:center;color:var(--et-line);font-size:18px;line-height:1;padding:2px 0;}
#et-app .et-chain-unlink{background:none;border:none;color:var(--et-muted);font-size:11px;text-decoration:underline;cursor:pointer;padding:0;margin-top:6px;font-family:inherit;}
#et-app .et-project-link-form{margin-top:16px;border-top:1px dashed var(--et-line);padding-top:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;}
#et-app .et-project-link-form > div{display:flex;flex-direction:column;gap:4px;}
#et-app .et-project-link-form label{font-size:11px;color:var(--et-muted);}
#et-app .et-project-link-form input[type=text],
#et-app .et-project-link-form input[type=number]{padding:8px 10px;border:1.5px solid var(--et-line);border-radius:8px;font-size:12.5px;font-family:inherit;}
#et-app .et-project-link-form .et-project-link-task{width:220px;}
#et-app .et-project-link-form .et-project-link-order{width:70px;}
#et-app .et-project-link-form button{padding:8px 14px;background:var(--et-navy);color:#fff;border:none;border-radius:8px;font-size:12.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;}
#et-app .et-project-badge-inline{display:inline-flex;align-items:center;gap:5px;font-size:11px;color:var(--et-muted);margin-top:6px;background:var(--et-surface);border:1px solid var(--et-line);border-radius:999px;padding:3px 10px;cursor:pointer;}
#et-app .et-project-badge-inline:hover{border-color:var(--et-navy);color:var(--et-navy);}
#et-app .et-tasks-day-heading{font-family:'Cairo',sans-serif;font-weight:700;font-size:11.5px;color:var(--et-muted);margin:14px 0 6px;padding-inline-start:2px;}
#et-app .et-tasks-day-heading:first-child{margin-top:0;}
#et-app .et-task-meta{margin-top:6px;}
#et-app .et-priority-pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:10.5px;font-weight:700;border:1px solid;white-space:nowrap;}
#et-app .et-priority-pill--low{background:rgba(107,118,132,.1);color:#6B7684;border-color:rgba(107,118,132,.3);}
#et-app .et-priority-pill--medium{background:rgba(78,66,184,.1);color:#4E42B8;border-color:rgba(78,66,184,.3);}
#et-app .et-priority-pill--high{background:rgba(226,169,59,.15);color:#a1731c;border-color:rgba(226,169,59,.4);}
#et-app .et-priority-pill--critical{background:rgba(214,72,63,.1);color:#D6483F;border-color:rgba(214,72,63,.3);}
#et-app .et-admin-emp-heading{font-family:'Cairo',sans-serif;font-weight:700;font-size:13px;color:var(--et-navy);margin:18px 0 8px;padding-bottom:6px;border-bottom:1px solid var(--et-line);}
#et-app .et-admin-emp-heading:first-child{margin-top:0;}
#et-app .et-admin-task{border:1px solid var(--et-line);border-radius:10px;padding:12px;margin-bottom:10px;background:var(--et-bg);}
#et-app .et-admin-task-top{display:flex;align-items:flex-start;gap:10px;}
#et-app .et-admin-task-top input[type=checkbox]{width:19px;height:19px;margin-top:1px;accent-color:var(--et-navy);cursor:pointer;flex-shrink:0;}
#et-app .et-admin-task-title{font-size:14px;font-weight:700;color:var(--et-ink);}
#et-app .et-admin-task-title--done{text-decoration:line-through;opacity:.65;}
#et-app .et-admin-task-meta{display:flex;gap:6px;align-items:center;margin-top:5px;flex-wrap:wrap;font-size:11.5px;color:var(--et-muted);}
#et-app .et-admin-comments{margin-top:10px;padding-top:10px;border-top:1px dashed var(--et-line);}
#et-app .et-admin-comment{font-size:12px;background:var(--et-surface);border:1px solid var(--et-line);border-radius:8px;padding:7px 9px;margin-bottom:6px;line-height:1.6;}
#et-app .et-admin-comment b{color:var(--et-navy);}
#et-app .et-admin-comment span{color:var(--et-muted);font-size:10.5px;display:block;margin-top:2px;}
#et-app .et-admin-comment-form{display:flex;gap:6px;margin-top:6px;}
#et-app .et-admin-comment-form input{flex:1;padding:8px 10px;border:1.5px solid var(--et-line);border-radius:8px;font-size:12.5px;font-family:inherit;}
#et-app .et-admin-comment-form button{padding:8px 12px;background:var(--et-navy);color:#fff;border:none;border-radius:8px;font-size:12px;font-family:'Cairo',sans-serif;font-weight:700;cursor:pointer;white-space:nowrap;}
#et-app .et-perf-month{padding:9px 12px;border:1.5px solid var(--et-line);border-radius:8px;font-size:13px;font-family:inherit;margin-bottom:14px;}
#et-app .et-perf-card{border:1px solid var(--et-line);border-radius:12px;padding:14px;margin-bottom:12px;background:var(--et-bg);}
#et-app .et-perf-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
#et-app .et-perf-name{font-family:'Cairo',sans-serif;font-weight:700;font-size:14px;color:var(--et-navy);}
#et-app .et-perf-badge{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;padding:5px 12px;border-radius:999px;font-family:'Cairo',sans-serif;}
#et-app .et-perf-badge--green{background:#e6f6ec;color:#1a7a41;}
#et-app .et-perf-badge--orange{background:#fff3e0;color:#b06a00;}
#et-app .et-perf-badge--red{background:#fde8e8;color:#b3261e;}
#et-app .et-perf-badge--gray{background:#eef0f2;color:var(--et-muted);}
#et-app .et-perf-score{font-family:'Cairo',sans-serif;font-weight:800;font-size:22px;}
#et-app .et-perf-bar{height:8px;border-radius:99px;background:#eef0f2;margin-top:10px;overflow:hidden;}
#et-app .et-perf-bar-fill{height:100%;border-radius:99px;}
#et-app .et-perf-breakdown{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;margin-top:12px;}
#et-app .et-perf-metric{background:var(--et-surface);border:1px solid var(--et-line);border-radius:9px;padding:9px 10px;}
#et-app .et-perf-metric-label{font-size:11px;color:var(--et-muted);}
#et-app .et-perf-metric-value{font-size:14px;font-weight:700;color:var(--et-ink);margin-top:2px;}
#et-app .et-perf-tip{font-size:12.5px;color:var(--et-muted);margin-top:10px;line-height:1.7;background:var(--et-surface);border-radius:8px;padding:9px 10px;border:1px dashed var(--et-line);}
#et-app .et-admin-add-row{display:flex;gap:6px;margin-bottom:8px;flex-wrap:wrap;align-items:center;}
#et-app .et-admin-add-row input[type=text]{flex:1;min-width:140px;padding:10px 12px;border:1.5px solid var(--et-line);border-radius:10px;font-size:13px;font-family:inherit;}
#et-app .et-admin-add-row select{padding:10px 8px;border:1.5px solid var(--et-line);border-radius:10px;font-size:12.5px;font-family:inherit;background:var(--et-surface);}
#et-app .et-admin-add-row .et-admin-add-due{padding:9px 8px;border:1.5px solid var(--et-line);border-radius:10px;font-size:12px;font-family:inherit;background:var(--et-surface);color:var(--et-ink);min-width:130px;}
#et-app .et-admin-add-row .et-remove-row{background:none;border:none;color:var(--et-danger);cursor:pointer;font-size:12px;padding:4px;}
@media (max-width:480px){#et-app{margin:12px auto;} #et-app .et-card{padding:22px 16px;border-radius:14px;} #et-app .et-grid-2{grid-template-columns:1fr;}}

/* ===== نظام "الحضور والانصراف والتحضير" ===== */
#et-app .et-att-card{background:var(--et-bg);border:1px solid var(--et-line);border-radius:14px;padding:18px;}
#et-app .et-att-card-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;}
#et-app .et-att-card-label{font-family:'Cairo',sans-serif;font-weight:700;font-size:13px;color:var(--et-navy);}
#et-app .et-att-status{display:inline-flex;align-items:center;gap:8px;font-family:'Cairo',sans-serif;font-weight:800;font-size:16px;padding:10px 16px;border-radius:12px;}
#et-app .et-att-status--green{background:var(--et-success-bg);color:var(--et-success);}
#et-app .et-att-status--orange{background:var(--et-warn-bg);color:var(--et-warn);}
#et-app .et-att-status--red{background:var(--et-danger-bg);color:var(--et-danger);}
#et-app .et-att-status--blue{background:#e8ecfb;color:#3648b3;}
#et-app .et-att-status--purple{background:#f1e6fb;color:#7a3fb0;}
#et-app .et-att-status--gold{background:#fff3e0;color:#b06a00;}
#et-app .et-att-status--gray{background:#eef0f2;color:var(--et-muted);}
#et-app .et-att-times{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px;}
#et-app .et-att-time-box{background:var(--et-surface);border:1px solid var(--et-line);border-radius:10px;padding:10px;text-align:center;}
#et-app .et-att-time-label{display:block;font-size:11px;color:var(--et-muted);margin-bottom:4px;}
#et-app .et-att-time-value{display:block;font-family:'Cairo',sans-serif;font-weight:800;font-size:15px;color:var(--et-navy);}
#et-app .et-att-badge{display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;font-family:'Cairo',sans-serif;white-space:nowrap;}
#et-app .et-att-badge--green{background:var(--et-success-bg);color:var(--et-success);}
#et-app .et-att-badge--orange{background:var(--et-warn-bg);color:var(--et-warn);}
#et-app .et-att-badge--red{background:var(--et-danger-bg);color:var(--et-danger);}
#et-app .et-att-badge--blue{background:#e8ecfb;color:#3648b3;}
#et-app .et-att-badge--purple{background:#f1e6fb;color:#7a3fb0;}
#et-app .et-att-badge--gold{background:#fff3e0;color:#b06a00;}
#et-app .et-att-badge--gray{background:#eef0f2;color:var(--et-muted);}
#et-app .et-table-wrap{overflow-x:auto;border:1px solid var(--et-line);border-radius:12px;}
#et-app .et-table{width:100%;border-collapse:collapse;font-size:12.5px;min-width:640px;}
#et-app .et-table th{text-align:right;background:var(--et-bg);padding:10px 12px;font-family:'Cairo',sans-serif;font-weight:700;color:var(--et-navy);border-bottom:1px solid var(--et-line);white-space:nowrap;}
#et-app .et-table td{padding:9px 12px;border-bottom:1px solid var(--et-line);vertical-align:middle;color:var(--et-ink);}
#et-app .et-table tr:last-child td{border-bottom:none;}
#et-app .et-table tr:hover td{background:var(--et-bg);}
#et-app .et-att-edit-btn{background:none;border:1.5px dashed var(--et-line);color:var(--et-navy);border-radius:8px;padding:5px 10px;font-size:11.5px;font-weight:700;font-family:'Cairo',sans-serif;cursor:pointer;white-space:nowrap;}
#et-app .et-att-audit-row{border:1px solid var(--et-line);border-radius:10px;padding:10px 12px;margin-bottom:8px;background:var(--et-bg);font-size:12.5px;line-height:1.8;}
#et-app .et-att-audit-row b{color:var(--et-navy);}
#et-app .et-att-modal-overlay{position:fixed;inset:0;background:rgba(15,18,28,.5);display:flex;align-items:center;justify-content:center;z-index:200;padding:16px;}
#et-app .et-att-modal{background:var(--et-surface);border-radius:16px;padding:20px;width:100%;max-width:440px;max-height:88vh;overflow-y:auto;box-shadow:0 20px 50px rgba(0,0,0,.25);}
#et-app .et-att-modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;font-family:'Cairo',sans-serif;font-size:15px;color:var(--et-navy);}
#et-app .et-att-modal-head button{background:none;border:none;font-size:16px;cursor:pointer;color:var(--et-muted);}
#et-app.et-dark .et-att-status--blue,#et-app.et-dark .et-att-badge--blue{background:#232a4d;color:#9db0ee;}
#et-app.et-dark .et-att-status--purple,#et-app.et-dark .et-att-badge--purple{background:#33244a;color:#cfa6f2;}
#et-app.et-dark .et-att-status--gold,#et-app.et-dark .et-att-badge--gold{background:#3a2e14;color:#e0b45c;}
#et-app.et-dark .et-att-status--gray,#et-app.et-dark .et-att-badge--gray{background:#2a2e39;color:var(--et-muted);}
#et-app.et-dark .et-att-card{background:#1c2029;border-color:#2a2e39;}
#et-app.et-dark .et-att-time-box{background:#12141a;border-color:#2a2e39;}
#et-app.et-dark .et-att-modal{background:#1c2029;}
#et-app.et-dark .et-att-audit-row{background:#1c2029;border-color:#2a2e39;}
@media (max-width:600px){#et-app .et-att-times{grid-template-columns:1fr;}}

/* شبكة أمان حاسمة: أي عنصر عليه class يضبط "display" صراحة (flex/inline-block/grid...) مثل .et-admin-shell
   أو .et-kanban-board أو .et-my-board أو .et-notif-badge، إذا كان عليه أيضًا خاصية HTML "hidden"، فإن قاعدة
   المتصفح الافتراضية [hidden]{display:none} تُهزَم من قاعدتنا الخاصة (لأن قواعد المؤلف تتغلب على قواعد المتصفح
   الافتراضية بصرف النظر عن التخصيص) — فيظل العنصر ظاهرًا رغم أنه "hidden"! هذا كان يسبب ظهور لوحة الإدارة
   الجانبية فوق شاشة "دخول الإدارة" وتراكب لوحات Kanban فوق القوائم. هذه القاعدة تضمن فوز hidden دائمًا مهما
   كانت قواعد display الأخرى، وتُكتب أخيرًا عمدًا ليست بحاجة !important بما أنها الأحدث بنفس الخصوصية — لكن
   نضيفها كضمان صريح حتى لو أُضيفت قواعد جديدة لاحقًا بنفس النمط الخاطئ. */
#et-app [hidden]{display:none!important;}
CSS;
	}

	private function js() {
		return <<<JS
(function(){
	var root = document.getElementById('et-app');
	if(!root) return;
	var REST = root.dataset.rest;
	var NONCE = root.dataset.nonce;
	var state = { employees: [], token: null, employeeId: null, employeeName: '', pendingId: null, pendingName: '', selectedFiles: [] };

	// "حالة العمل الداخلية": منفصلة عن حالة المهمة نفسها (pending/done)، توضح تحديدًا ماذا يفعل الموظف الآن
	var WORK_STATUS_OPTS = [
		['in_progress', 'يعمل عليها'], ['started', 'بدأ العمل'], ['partial', 'أنجز جزءًا'],
		['done_part', 'أكمل جزءه'], ['need_help', 'يحتاج مساعدة'], ['problem', 'ظهرت مشكلة'],
		['waiting_person', 'بانتظار شخص آخر'], ['waiting_admin', 'بانتظار الإدارة']
	];
	var WORK_STATUS_LABELS = {};
	WORK_STATUS_OPTS.forEach(function(o){ WORK_STATUS_LABELS[o[0]] = o[1]; });

	var viewPicker = document.getElementById('et-view-picker');
	var viewCode = document.getElementById('et-view-code');
	var viewForm = document.getElementById('et-view-form');
	var viewSuccess = document.getElementById('et-view-success');
	var viewAdmin = document.getElementById('et-view-admin');
	var searchInput = document.getElementById('et-search-input');
	var searchResults = document.getElementById('et-search-results');
	var pickerMsg = document.getElementById('et-picker-msg');

	/* ---------- الوضع الداكن ---------- */
	var darkToggle = document.getElementById('et-dark-toggle');
	function applyDarkMode(on){
		root.classList.toggle('et-dark', on);
		darkToggle.textContent = on ? '☀️' : '🌙';
		try { localStorage.setItem('et-dark-mode', on ? '1' : '0'); } catch(e){}
	}
	darkToggle.addEventListener('click', function(){ applyDarkMode(!root.classList.contains('et-dark')); });
	try { if(localStorage.getItem('et-dark-mode') === '1'){ applyDarkMode(true); } } catch(e){}

	/* ---------- مركز الإشعارات (يعمل لكل من الموظف والإدارة، حسب مين مسجّل دخول حاليًا) ---------- */
	var notifBell = document.getElementById('et-notif-bell');
	var notifPanel = document.getElementById('et-notif-panel');
	var notifBadge = document.getElementById('et-notif-badge');
	var notifList = document.getElementById('et-notif-list');
	var notifEmpty = document.getElementById('et-notif-empty');
	var notifMarkReadBtn = document.getElementById('et-notif-mark-read');

	/** يحدّد صاحب جرس الإشعارات حسب الشاشة **الظاهرة فعليًا** الآن، لا فقط أي رمز دخول محفوظ بالذاكرة.
	 *  سبب الحماية هذه: adminState.token يبقى محفوظًا (بالذاكرة و sessionStorage) حتى بعد الضغط على "‹
	 *  رجوع لصفحة الموظفين" لأن هذا يسمح للإدارة بالعودة السريعة للوحتها دون إعادة كتابة الرمز السري —
	 *  فلو اعتمدنا وجود الرمز فقط (بدل الشاشة الظاهرة)، أي موظف يسجّل دخوله لاحقًا بنفس المتصفح والتبويب
	 *  (جهاز مشترك) كان سيرى شارة/قائمة إشعارات **الإدارة** بدل إشعاراته الخاصة — وهذا بالضبط ما حدث. */
	function currentNotifContext(){
		var onAdminView = !viewAdmin.hidden;
		if(onAdminView){
			return adminState.token ? { path: '/admin/notifications', markPath: '/admin/notifications/mark-read', token: adminState.token } : null;
		}
		return state.token ? { path: '/notifications', markPath: '/notifications/mark-read', token: state.token } : null;
	}
	function refreshNotifBadge(){
		var ctx = currentNotifContext();
		if(!ctx){ notifBell.hidden = true; return; }
		notifBell.hidden = false;
		apiFetch(ctx.path + '?token=' + encodeURIComponent(ctx.token)).then(function(data){
			if(data.unread > 0){ notifBadge.hidden = false; notifBadge.textContent = data.unread > 9 ? '9+' : data.unread; }
			else { notifBadge.hidden = true; }
		}).catch(function(){});
	}
	function loadNotifPanel(){
		var ctx = currentNotifContext();
		if(!ctx) return;
		notifList.innerHTML = 'جارِ التحميل…';
		apiFetch(ctx.path + '?token=' + encodeURIComponent(ctx.token)).then(function(data){
			notifList.innerHTML = '';
			var items = data.items || [];
			notifEmpty.hidden = items.length > 0;
			items.forEach(function(n){
				var el = document.createElement('div');
				el.className = 'et-notif-item' + (!n.is_read ? ' et-notif-item--unread' : '');
				el.textContent = n.message;
				var d = document.createElement('div');
				d.className = 'et-notif-item-date'; d.textContent = n.date;
				el.appendChild(d);
				notifList.appendChild(el);
			});
		}).catch(function(){ notifList.innerHTML = ''; });
	}
	notifBell.addEventListener('click', function(){
		notifPanel.hidden = !notifPanel.hidden;
		if(!notifPanel.hidden){ loadNotifPanel(); }
	});
	notifMarkReadBtn.addEventListener('click', function(){
		var ctx = currentNotifContext();
		if(!ctx) return;
		apiFetch(ctx.markPath, {
			method: 'POST', headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: ctx.token })
		}).then(function(){ refreshNotifBadge(); loadNotifPanel(); }).catch(function(){});
	});
	document.addEventListener('click', function(e){
		if(!notifPanel.hidden && !notifPanel.contains(e.target) && e.target !== notifBell){ notifPanel.hidden = true; }
	});
	notifBell.hidden = true;
	setInterval(refreshNotifBadge, 60000);

	/* ---------- بحث عام بالهيدر (يظهر فقط داخل تبويب الإدارة، ويفلتر المهام المعروضة حاليًا) ---------- */
	var headerSearch = document.getElementById('et-header-search');
	headerSearch.addEventListener('input', function(){
		var q = headerSearch.value.trim().toLowerCase();
		document.querySelectorAll('.et-admin-task, .et-perf-card, .et-team-card').forEach(function(card){
			var text = card.textContent.toLowerCase();
			card.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
		});
	});

	var form = document.getElementById('et-update-form');
	var submitBtn = document.getElementById('et-submit-btn');
	var formError = document.getElementById('et-form-error');
	var alreadyMsg = document.getElementById('et-already-msg');

	var codeGreeting = document.getElementById('et-code-greeting');
	var codeInput = document.getElementById('et-code-input');
	var codeMsg = document.getElementById('et-code-msg');
	var codeSubmit = document.getElementById('et-code-submit');
	var codeBack = document.getElementById('et-code-back');

	var tabAttendance = document.getElementById('et-tab-attendance');
	var panelAttendance = document.getElementById('et-panel-attendance');
	var tabUpdate = document.getElementById('et-tab-update');
	var tabTasks = document.getElementById('et-tab-tasks');
	var tabHelp = document.getElementById('et-tab-help');
	var tabReplies = document.getElementById('et-tab-replies');
	var tabPerformance = document.getElementById('et-tab-performance');
	var tabLeave = document.getElementById('et-tab-leave');
	var tabPermission = document.getElementById('et-tab-permission');
	var panelLeave = document.getElementById('et-panel-leave');
	var panelPermissionMain = document.getElementById('et-panel-permission');
	var tasksCountBadge = document.getElementById('et-tasks-count');
	var repliesCountBadge = document.getElementById('et-replies-count');
	var panelUpdate = document.getElementById('et-panel-update');
	var panelTasks = document.getElementById('et-panel-tasks');
	var panelHelp = document.getElementById('et-panel-help');
	var panelReplies = document.getElementById('et-panel-replies');
	var panelPerformance = document.getElementById('et-panel-performance');
	var helpNoTasksEl = document.getElementById('et-help-no-tasks');
	var helpFormWrap = document.getElementById('et-help-form-wrap');
	var helpTaskSelect = document.getElementById('et-help-task-select');
	var helpPeerSelect = document.getElementById('et-help-peer-select');
	var helpPendingBox = document.getElementById('et-help-pending-box');
	var helpTypeSelect = document.getElementById('et-help-type-select');
	var helpMessageInput = document.getElementById('et-help-message-input');
	var helpFileInput = document.getElementById('et-help-file-input');
	var helpFileNameEl = document.getElementById('et-help-file-name');
	var helpMsgEl = document.getElementById('et-help-msg');
	var helpSubmitBtn = document.getElementById('et-help-submit-btn');
	var handoffMessageInput = document.getElementById('et-handoff-message-input');
	var handoffFileInput = document.getElementById('et-handoff-file-input');
	var handoffFileNameEl = document.getElementById('et-handoff-file-name');
	var handoffMsgEl = document.getElementById('et-handoff-msg');
	var handoffSubmitBtn = document.getElementById('et-handoff-submit-btn');
	var helpTasksData = [];

	function showChosenFileName(fileInput, labelEl){
		if(fileInput.files && fileInput.files.length){
			labelEl.hidden = false;
			labelEl.textContent = '📎 ' + fileInput.files[0].name;
		} else {
			labelEl.hidden = true;
		}
	}
	helpFileInput.addEventListener('change', function(){ showChosenFileName(helpFileInput, helpFileNameEl); });
	handoffFileInput.addEventListener('change', function(){ showChosenFileName(handoffFileInput, handoffFileNameEl); });
	var perfMonthInput = document.getElementById('et-perf-month');
	var perfLoading = document.getElementById('et-perf-loading');
	var perfContent = document.getElementById('et-perf-content');
	var tasksLoading = document.getElementById('et-tasks-loading');
	var tasksEmpty = document.getElementById('et-tasks-empty');
	var tasksWrap = document.getElementById('et-tasks-wrap');
	var tasksPrevSection = document.getElementById('et-tasks-prev-section');
	var tasksPrevList = document.getElementById('et-tasks-prev-list');
	var tasksCurrentSection = document.getElementById('et-tasks-current-section');
	var tasksCurrentList = document.getElementById('et-tasks-current-list');
	var tasksLoaded = false;
	var myViewToggleList = document.getElementById('et-my-view-toggle-list');
	var myViewToggleBoard = document.getElementById('et-my-view-toggle-board');
	var myBoard = document.getElementById('et-my-board');
	var myTasksCache = [];
	var myViewMode = 'list';
	var repliesLoading = document.getElementById('et-replies-loading');
	var repliesEmpty = document.getElementById('et-replies-empty');
	var repliesList = document.getElementById('et-replies-list');

	function showView(name){
		viewPicker.hidden = name !== 'picker';
		viewCode.hidden = name !== 'code';
		viewForm.hidden = name !== 'form';
		viewSuccess.hidden = name !== 'success';
		viewAdmin.hidden = name !== 'admin';
		// لوحة الإدارة ولوحة الموظف صارتا بنفس هيكل "شريط جانبي + محتوى" فتحتاجان عرضًا أوسع
		// من عرض بطاقة "اختيار الموظف" المخصص أصلًا لهاتف بعرض ضيق
		root.classList.toggle('et-wide', name === 'admin' || name === 'form');
		// نُحدّث جرس الإشعارات فورًا عند أي تغيّر شاشة (بدل الانتظار لدورة الفحص كل 60 ثانية) حتى لا تبقى
		// شارة/محتوى الطرف السابق (مثلاً الإدارة) ظاهرة ولو للحظات بعد الانتقال لشاشة موظف على نفس الجهاز.
		notifPanel.hidden = true;
		refreshNotifBadge();
	}

	function showTab(name){
		tabAttendance.className = 'et-tab' + (name === 'attendance' ? ' et-tab--active' : '');
		tabUpdate.className = 'et-tab' + (name === 'update' ? ' et-tab--active' : '');
		tabTasks.className = 'et-tab' + (name === 'tasks' ? ' et-tab--active' : '');
		tabHelp.className = 'et-tab' + (name === 'help' ? ' et-tab--active' : '');
		tabReplies.className = 'et-tab' + (name === 'replies' ? ' et-tab--active' : '');
		tabPerformance.className = 'et-tab' + (name === 'performance' ? ' et-tab--active' : '');
		tabLeave.className = 'et-tab' + (name === 'leave' ? ' et-tab--active' : '');
		tabPermission.className = 'et-tab' + (name === 'permission' ? ' et-tab--active' : '');
		panelAttendance.hidden = name !== 'attendance';
		panelUpdate.hidden = name !== 'update';
		panelTasks.hidden = name !== 'tasks';
		panelHelp.hidden = name !== 'help';
		panelReplies.hidden = name !== 'replies';
		panelPerformance.hidden = name !== 'performance';
		panelLeave.hidden = name !== 'leave';
		panelPermissionMain.hidden = name !== 'permission';
		// نعيد تحميل المهام/الردود/الأداء كل مرة يفتح فيها التبويب (وليس مرة واحدة فقط) حتى تظهر أي مهام أو
		// تعليقات أضافتها الإدارة بعد أول تحميل، بدل الاعتماد على تخزين قديم في المتصفح.
		if(name === 'tasks'){ loadWeeklyTasks(); }
		if(name === 'help'){ loadHelpPanel(); }
		if(name === 'replies'){ loadMyUpdateReplies(); }
		if(name === 'performance'){ loadMyPerformance(); }
		if(name === 'leave'){ loadLeaveBalance(); loadLeaveRequests(); loadSickRequests(); }
		if(name === 'permission'){ loadPermissionRequests(); }
		if(name === 'attendance'){ loadAttendanceToday(); loadAttendanceHistory(); }
	}
	tabAttendance.addEventListener('click', function(){ showTab('attendance'); });
	tabUpdate.addEventListener('click', function(){ showTab('update'); });
	tabTasks.addEventListener('click', function(){ showTab('tasks'); });
	tabHelp.addEventListener('click', function(){ showTab('help'); });
	tabReplies.addEventListener('click', function(){ showTab('replies'); });
	tabLeave.addEventListener('click', function(){ showTab('leave'); });
	tabPermission.addEventListener('click', function(){ showTab('permission'); });
	tabPerformance.addEventListener('click', function(){ showTab('performance'); });

	/* ================= نظام "الحضور والانصراف" — واجهة الموظف ================= */

	var attTodayDateEl = document.getElementById('et-att-today-date');
	var attStatusBadge = document.getElementById('et-att-status-badge');
	var attTimesEl = document.getElementById('et-att-times');
	var attTimeIn = document.getElementById('et-att-time-in');
	var attTimeOut = document.getElementById('et-att-time-out');
	var attTimeWorked = document.getElementById('et-att-time-worked');
	var attExtraInfo = document.getElementById('et-att-extra-info');
	var attMsg = document.getElementById('et-att-msg');
	var attCheckinBtn = document.getElementById('et-att-checkin-btn');
	var attCheckoutBtn = document.getElementById('et-att-checkout-btn');
	var attHistoryLoading = document.getElementById('et-att-history-loading');
	var attHistoryEmpty = document.getElementById('et-att-history-empty');
	var attHistoryList = document.getElementById('et-att-history-list');

	var ATT_ICONS = { present:'🟢', late:'🟡', absent:'🔴', leave:'🔵', sick:'🟣', permission:'🟠', not_yet:'⚪', off:'⚪' };

	function fmtTime(dtStr){
		if(!dtStr) return '—';
		var d = new Date(dtStr.replace(' ', 'T'));
		if(isNaN(d.getTime())) return '—';
		var h = d.getHours(), m = d.getMinutes();
		var ampm = h >= 12 ? 'م' : 'ص';
		var h12 = h % 12; if(h12 === 0) h12 = 12;
		return h12 + ':' + (m < 10 ? '0' : '') + m + ' ' + ampm;
	}

	/** رسائل مفهومة للمستخدم بدل أخطاء GPS التقنية — يغطي: رفض الصلاحية، عدم توفر GPS، البطء، عدم الدعم */
	function getLocation(){
		return new Promise(function(resolve, reject){
			if(!('geolocation' in navigator)){
				reject('هذا الجهاز أو المتصفح لا يدعم تحديد الموقع الجغرافي.');
				return;
			}
			navigator.geolocation.getCurrentPosition(
				function(pos){ resolve(pos.coords); },
				function(err){
					if(err.code === err.PERMISSION_DENIED){
						reject('تم رفض صلاحية الوصول للموقع. الرجاء السماح بالوصول لموقعك من إعدادات المتصفح ثم إعادة المحاولة.');
					} else if(err.code === err.POSITION_UNAVAILABLE){
						reject('تعذّر تحديد موقعك الحالي (GPS غير متاح). تأكد من تفعيل خدمة الموقع بجهازك وحاول مجددًا.');
					} else if(err.code === err.TIMEOUT){
						reject('استغرق تحديد موقعك وقتًا طويلًا. حاول مجددًا في مكان مفتوح بعيدًا عن المباني.');
					} else {
						reject('تعذّر تحديد موقعك الحالي. حاول مجددًا.');
					}
				},
				{ enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
			);
		});
	}

	function showAttMsg(text, type){
		attMsg.hidden = false;
		attMsg.className = 'et-inline-msg et-inline-msg--' + (type || 'error');
		attMsg.textContent = text;
	}

	function renderAttendanceStatus(s){
		attMsg.hidden = true;
		var color = s.status_color || 'gray';
		attStatusBadge.className = 'et-att-status et-att-status--' + color;
		attStatusBadge.textContent = (ATT_ICONS[s.status] || '⚪') + ' ' + s.status_label;
		attTodayDateEl.textContent = s.date;

		var hasTimes = !!(s.check_in || s.check_out);
		attTimesEl.hidden = !hasTimes;
		attTimeIn.textContent = s.check_in ? fmtTime(s.check_in) : '—';
		attTimeOut.textContent = s.check_out ? fmtTime(s.check_out) : '—';
		attTimeWorked.textContent = s.worked_label || '—';

		var extra = '';
		if(s.status === 'late' && s.late_minutes > 0){ extra = 'متأخر ' + s.late_minutes + ' دقيقة عن بداية الدوام.'; }
		if(s.permission){ extra = '🕐 لديك استئذان معتمد اليوم من ' + s.permission.time_out + (s.permission.time_return ? (' إلى ' + s.permission.time_return) : '') + (s.permission.reason ? (' — ' + s.permission.reason) : ''); }
		if(s.leave){ extra = '🏖️ لديك إجازة سنوية معتمدة اليوم (' + s.leave.start_date + ' إلى ' + s.leave.end_date + ').'; }
		if(s.sick){ extra = '🩺 لديك إجازة مرضية معتمدة اليوم (' + s.sick.start_date + ' إلى ' + s.sick.end_date + ').'; }
		if(s.is_manual){ extra += (extra ? ' ' : '') + '✏️ عُدِّل هذا السجل يدويًا من الإدارة.'; }
		attExtraInfo.hidden = !extra;
		attExtraInfo.textContent = extra;

		var blockedByLeave = !!(s.leave || s.sick);
		attCheckinBtn.hidden = !( !s.check_in && !blockedByLeave && s.status !== 'off' );
		attCheckoutBtn.hidden = !( s.check_in && !s.check_out );
	}

	function loadAttendanceToday(){
		apiFetch('/attendance/today?token=' + encodeURIComponent(state.token)).then(function(data){
			renderAttendanceStatus(data);
		}).catch(function(err){
			showAttMsg(typeof err === 'string' ? err : 'تعذّر تحميل حالة الحضور.', 'error');
		});
	}

	attCheckinBtn.addEventListener('click', function(){
		attCheckinBtn.disabled = true;
		attMsg.hidden = true;
		getLocation().then(function(coords){
			return apiFetch('/attendance/check-in', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: state.token, lat: coords.latitude, lng: coords.longitude, accuracy: coords.accuracy })
			});
		}).then(function(data){
			renderAttendanceStatus(data.status);
			showAttMsg('✅ تم تسجيل حضورك بنجاح.', 'success');
			loadAttendanceHistory();
		}).catch(function(err){
			showAttMsg(typeof err === 'string' ? err : 'تعذّر تسجيل الحضور، حاول مجددًا.', 'error');
		}).then(function(){ attCheckinBtn.disabled = false; });
	});

	attCheckoutBtn.addEventListener('click', function(){
		attCheckoutBtn.disabled = true;
		attMsg.hidden = true;
		getLocation().then(function(coords){
			return apiFetch('/attendance/check-out', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: state.token, lat: coords.latitude, lng: coords.longitude, accuracy: coords.accuracy })
			});
		}).then(function(data){
			renderAttendanceStatus(data.status);
			showAttMsg('✅ تم تسجيل انصرافك بنجاح.', 'success');
			loadAttendanceHistory();
		}).catch(function(err){
			showAttMsg(typeof err === 'string' ? err : 'تعذّر تسجيل الانصراف، حاول مجددًا.', 'error');
		}).then(function(){ attCheckoutBtn.disabled = false; });
	});

	function loadAttendanceHistory(){
		attHistoryLoading.hidden = false; attHistoryEmpty.hidden = true; attHistoryList.innerHTML = '';
		apiFetch('/attendance/history?token=' + encodeURIComponent(state.token)).then(function(data){
			attHistoryLoading.hidden = true;
			var items = data.items || [];
			if(!items.length){ attHistoryEmpty.hidden = false; return; }
			items.forEach(function(s){
				var row = document.createElement('div');
				row.className = 'et-task-item';
				row.style.flexDirection = 'column';
				row.style.alignItems = 'stretch';
				var top = document.createElement('div');
				top.style.cssText = 'display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;';
				var badge = document.createElement('span');
				badge.className = 'et-att-badge et-att-badge--' + (s.status_color || 'gray');
				badge.textContent = (ATT_ICONS[s.status] || '⚪') + ' ' + s.status_label;
				var dateEl = document.createElement('b'); dateEl.textContent = s.date;
				top.appendChild(dateEl); top.appendChild(badge);
				row.appendChild(top);
				if(s.check_in || s.check_out){
					var times = document.createElement('div');
					times.className = 'et-sub'; times.style.marginTop = '4px';
					times.textContent = 'الحضور: ' + (s.check_in ? fmtTime(s.check_in) : '—') + '   |   الانصراف: ' + (s.check_out ? fmtTime(s.check_out) : '—') + (s.worked_label ? ('   |   ساعات العمل: ' + s.worked_label) : '');
					row.appendChild(times);
				}
				attHistoryList.appendChild(row);
			});
		}).catch(function(){
			attHistoryLoading.hidden = true;
			attHistoryEmpty.hidden = false;
		});
	}

	/* ================= نظام "الإجازات والاستئذانات" — واجهة الموظف ================= */

	function leaveStatusColor(status){
		if(status === 'approved') return 'green';
		if(status === 'rejected') return 'red';
		if(status === 'cancelled') return 'gray';
		return 'orange';
	}

	var leaveSubtabAnnual = document.getElementById('et-leave-subtab-annual');
	var leaveSubtabSick = document.getElementById('et-leave-subtab-sick');
	var leaveAnnualSection = document.getElementById('et-leave-annual-section');
	var leaveSickSection = document.getElementById('et-leave-sick-section');
	leaveSubtabAnnual.addEventListener('click', function(){
		leaveSubtabAnnual.className = 'et-view-toggle-btn et-view-toggle-btn--active';
		leaveSubtabSick.className = 'et-view-toggle-btn';
		leaveAnnualSection.hidden = false; leaveSickSection.hidden = true;
	});
	leaveSubtabSick.addEventListener('click', function(){
		leaveSubtabSick.className = 'et-view-toggle-btn et-view-toggle-btn--active';
		leaveSubtabAnnual.className = 'et-view-toggle-btn';
		leaveSickSection.hidden = false; leaveAnnualSection.hidden = true;
	});

	// ---- الرصيد ----
	var lbLoading = document.getElementById('et-leave-balance-loading');
	var lbCards = document.getElementById('et-leave-balance-cards');
	var lbRemaining = document.getElementById('et-lb-remaining');
	var lbUsed = document.getElementById('et-lb-used');
	var lbEntitled = document.getElementById('et-lb-entitled');
	var lbProgressWrap = document.getElementById('et-lb-progress-wrap');
	var lbProgressFill = document.getElementById('et-lb-progress-fill');
	var lbProgressLabel = document.getElementById('et-lb-progress-label');

	function loadLeaveBalance(){
		lbLoading.hidden = false; lbCards.hidden = true; lbProgressWrap.hidden = true;
		apiFetch('/leave/summary?token=' + encodeURIComponent(state.token)).then(function(data){
			lbLoading.hidden = true; lbCards.hidden = false; lbProgressWrap.hidden = false;
			lbRemaining.textContent = data.remaining_days;
			lbUsed.textContent = data.used_days;
			lbEntitled.textContent = data.total_entitled;
			var pct = data.total_entitled > 0 ? Math.max(0, Math.min(100, Math.round((data.used_days / data.total_entitled) * 100))) : 0;
			lbProgressFill.style.width = pct + '%';
			lbProgressLabel.textContent = pct + '%';
		}).catch(function(){
			lbLoading.hidden = false;
			lbLoading.textContent = 'تعذر تحميل الرصيد.';
		});
	}

	// ---- طلب إجازة سنوية جديد ----
	var leaveNewBtn = document.getElementById('et-leave-new-btn');
	var leaveFormWrap = document.getElementById('et-leave-form-wrap');
	var leaveStart = document.getElementById('et-leave-start');
	var leaveEnd = document.getElementById('et-leave-end');
	var leaveDaysPreview = document.getElementById('et-leave-days-preview');
	var leaveNotes = document.getElementById('et-leave-notes');
	var leaveMsg = document.getElementById('et-leave-msg');
	var leaveSubmitBtn = document.getElementById('et-leave-submit-btn');

	leaveNewBtn.addEventListener('click', function(){ leaveFormWrap.hidden = !leaveFormWrap.hidden; });

	function previewLeaveDays(){
		leaveDaysPreview.textContent = '';
		if(!leaveStart.value || !leaveEnd.value) return;
		apiFetch('/leave/calc?token=' + encodeURIComponent(state.token) + '&start_date=' + leaveStart.value + '&end_date=' + leaveEnd.value).then(function(data){
			leaveDaysPreview.textContent = '📆 عدد أيام العمل الفعلية (باستثناء الجمعة والسبت): ' + data.days + ' يوم';
		}).catch(function(err){
			leaveDaysPreview.textContent = typeof err === 'string' ? err : '';
		});
	}
	leaveStart.addEventListener('change', previewLeaveDays);
	leaveEnd.addEventListener('change', previewLeaveDays);

	leaveSubmitBtn.addEventListener('click', function(){
		leaveMsg.hidden = true;
		if(!leaveStart.value || !leaveEnd.value){
			leaveMsg.hidden = false; leaveMsg.className = 'et-inline-msg et-inline-msg--error';
			leaveMsg.textContent = 'الرجاء تحديد تاريخ البداية والنهاية.';
			return;
		}
		leaveSubmitBtn.disabled = true;
		apiFetch('/leave/requests/create', {
			method: 'POST', headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: state.token, start_date: leaveStart.value, end_date: leaveEnd.value, notes: leaveNotes.value })
		}).then(function(){
			toast('تم إرسال طلب الإجازة بنجاح.');
			leaveStart.value = ''; leaveEnd.value = ''; leaveNotes.value = ''; leaveDaysPreview.textContent = '';
			leaveFormWrap.hidden = true;
			loadLeaveRequests(); loadLeaveBalance();
		}).catch(function(err){
			leaveMsg.hidden = false; leaveMsg.className = 'et-inline-msg et-inline-msg--error';
			leaveMsg.textContent = typeof err === 'string' ? err : 'تعذر إرسال الطلب.';
		}).then(function(){ leaveSubmitBtn.disabled = false; });
	});

	var leaveListLoading = document.getElementById('et-leave-list-loading');
	var leaveListEmpty = document.getElementById('et-leave-list-empty');
	var leaveList = document.getElementById('et-leave-list');

	function loadLeaveRequests(){
		leaveListLoading.hidden = false; leaveListEmpty.hidden = true; leaveList.innerHTML = '';
		apiFetch('/leave/requests?token=' + encodeURIComponent(state.token)).then(function(data){
			leaveListLoading.hidden = true;
			var items = data.requests || [];
			if(!items.length){ leaveListEmpty.hidden = false; return; }
			items.forEach(function(r){ leaveList.appendChild(buildLeaveCard(r)); });
		}).catch(function(){
			leaveListLoading.hidden = true; leaveListEmpty.hidden = false;
			leaveListEmpty.textContent = 'تعذر تحميل الطلبات.';
		});
	}

	function buildLeaveCard(r){
		var box = document.createElement('div');
		box.className = 'et-admin-task';
		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = 'من ' + r.start_date + ' إلى ' + r.end_date + ' (' + r.days_count + ' يوم)';
		box.appendChild(title);
		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var badge = document.createElement('span');
		badge.className = perfBadgeClass(leaveStatusColor(r.status));
		badge.textContent = r.status_label;
		meta.appendChild(badge);
		if(r.added_by_admin){
			var adm = document.createElement('span'); adm.textContent = '📌 إجازة مسجلة من الإدارة'; meta.appendChild(adm);
		}
		box.appendChild(meta);
		if(r.notes){ var n = document.createElement('div'); n.className = 'et-task-desc'; n.textContent = '📝 ' + r.notes; box.appendChild(n); }
		if(r.status === 'rejected' && r.rejection_reason){ var rr = document.createElement('div'); rr.className = 'et-task-desc'; rr.textContent = '❌ سبب الرفض: ' + r.rejection_reason; box.appendChild(rr); }
		if(r.admin_notes){ var an = document.createElement('div'); an.className = 'et-task-desc'; an.textContent = '💬 ملاحظة الإدارة: ' + r.admin_notes; box.appendChild(an); }
		if(r.status === 'pending' && !r.added_by_admin){
			var cancelBtn = document.createElement('button');
			cancelBtn.type = 'button'; cancelBtn.className = 'et-task-update-toggle';
			cancelBtn.textContent = 'إلغاء الطلب';
			cancelBtn.addEventListener('click', function(){
				if(!confirm('هل تريد إلغاء طلب الإجازة هذا؟')) return;
				apiFetch('/leave/requests/cancel', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: state.token, id: r.id })
				}).then(function(){ toast('تم إلغاء الطلب.'); loadLeaveRequests(); loadLeaveBalance(); }).catch(function(err){
					alert(typeof err === 'string' ? err : 'تعذر إلغاء الطلب.');
				});
			});
			box.appendChild(cancelBtn);
		}
		return box;
	}

	// ---- الإجازة المرضية ----
	var sickNewBtn = document.getElementById('et-sick-new-btn');
	var sickFormWrap = document.getElementById('et-sick-form-wrap');
	var sickStart = document.getElementById('et-sick-start');
	var sickEnd = document.getElementById('et-sick-end');
	var sickFileInput = document.getElementById('et-sick-file-input');
	var sickFileNameEl = document.getElementById('et-sick-file-name');
	var sickNotes = document.getElementById('et-sick-notes');
	var sickMsg = document.getElementById('et-sick-msg');
	var sickSubmitBtn = document.getElementById('et-sick-submit-btn');
	sickNewBtn.addEventListener('click', function(){ sickFormWrap.hidden = !sickFormWrap.hidden; });
	sickFileInput.addEventListener('change', function(){ showChosenFileName(sickFileInput, sickFileNameEl); });

	sickSubmitBtn.addEventListener('click', function(){
		sickMsg.hidden = true;
		if(!sickStart.value || !sickEnd.value){
			sickMsg.hidden = false; sickMsg.className = 'et-inline-msg et-inline-msg--error';
			sickMsg.textContent = 'الرجاء تحديد تاريخ البداية والنهاية.';
			return;
		}
		sickSubmitBtn.disabled = true;
		var fd = new FormData();
		fd.append('token', state.token);
		fd.append('start_date', sickStart.value);
		fd.append('end_date', sickEnd.value);
		fd.append('notes', sickNotes.value);
		if(sickFileInput.files && sickFileInput.files.length){ fd.append('attachment', sickFileInput.files[0], sickFileInput.files[0].name); }
		apiFetch('/sick-leave/requests/create', { method: 'POST', body: fd }).then(function(){
			toast('تم إرسال طلب الإجازة المرضية بنجاح.');
			sickStart.value = ''; sickEnd.value = ''; sickNotes.value = ''; sickFileInput.value = ''; sickFileNameEl.hidden = true;
			sickFormWrap.hidden = true;
			loadSickRequests();
		}).catch(function(err){
			sickMsg.hidden = false; sickMsg.className = 'et-inline-msg et-inline-msg--error';
			sickMsg.textContent = typeof err === 'string' ? err : 'تعذر إرسال الطلب.';
		}).then(function(){ sickSubmitBtn.disabled = false; });
	});

	var sickListLoading = document.getElementById('et-sick-list-loading');
	var sickListEmpty = document.getElementById('et-sick-list-empty');
	var sickList = document.getElementById('et-sick-list');

	function loadSickRequests(){
		sickListLoading.hidden = false; sickListEmpty.hidden = true; sickList.innerHTML = '';
		apiFetch('/sick-leave/requests?token=' + encodeURIComponent(state.token)).then(function(data){
			sickListLoading.hidden = true;
			var items = data.requests || [];
			if(!items.length){ sickListEmpty.hidden = false; return; }
			items.forEach(function(r){ sickList.appendChild(buildSickCard(r)); });
		}).catch(function(){
			sickListLoading.hidden = true; sickListEmpty.hidden = false;
			sickListEmpty.textContent = 'تعذر تحميل السجل.';
		});
	}

	function buildSickCard(r){
		var box = document.createElement('div');
		box.className = 'et-admin-task';
		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = 'من ' + r.start_date + ' إلى ' + r.end_date + ' (' + r.days_count + ' يوم)';
		box.appendChild(title);
		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var badge = document.createElement('span');
		badge.className = perfBadgeClass(leaveStatusColor(r.status));
		badge.textContent = r.status_label;
		meta.appendChild(badge);
		box.appendChild(meta);
		if(r.notes){ var n = document.createElement('div'); n.className = 'et-task-desc'; n.textContent = '📝 ' + r.notes; box.appendChild(n); }
		if(r.attachment_url){
			var att = document.createElement('div'); att.className = 'et-task-desc';
			var link = document.createElement('a'); link.href = r.attachment_url; link.target = '_blank'; link.rel = 'noopener';
			link.textContent = '📎 ' + (r.attachment_name || 'عرض الملف المرفق');
			att.appendChild(link); box.appendChild(att);
		}
		if(r.status === 'rejected' && r.rejection_reason){ var rr = document.createElement('div'); rr.className = 'et-task-desc'; rr.textContent = '❌ سبب الرفض: ' + r.rejection_reason; box.appendChild(rr); }
		if(r.admin_notes){ var an = document.createElement('div'); an.className = 'et-task-desc'; an.textContent = '💬 ملاحظة الإدارة: ' + r.admin_notes; box.appendChild(an); }
		return box;
	}

	// ---- الاستئذانات ----
	var permissionNewBtn = document.getElementById('et-permission-new-btn');
	var permissionFormWrap = document.getElementById('et-permission-form-wrap');
	var permissionDate = document.getElementById('et-permission-date');
	var permissionReason = document.getElementById('et-permission-reason');
	var permissionTimeOut = document.getElementById('et-permission-time-out');
	var permissionTimeReturn = document.getElementById('et-permission-time-return');
	var permissionNotes = document.getElementById('et-permission-notes');
	var permissionMsg = document.getElementById('et-permission-msg');
	var permissionSubmitBtn = document.getElementById('et-permission-submit-btn');
	permissionNewBtn.addEventListener('click', function(){ permissionFormWrap.hidden = !permissionFormWrap.hidden; });

	permissionSubmitBtn.addEventListener('click', function(){
		permissionMsg.hidden = true;
		if(!permissionDate.value || !permissionTimeOut.value){
			permissionMsg.hidden = false; permissionMsg.className = 'et-inline-msg et-inline-msg--error';
			permissionMsg.textContent = 'الرجاء تعبئة التاريخ ووقت الخروج.';
			return;
		}
		permissionSubmitBtn.disabled = true;
		apiFetch('/permission/requests/create', {
			method: 'POST', headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: state.token, perm_date: permissionDate.value, time_out: permissionTimeOut.value, time_return: permissionTimeReturn.value, reason: permissionReason.value, notes: permissionNotes.value })
		}).then(function(){
			toast('تم إرسال طلب الاستئذان بنجاح.');
			permissionDate.value = ''; permissionReason.value = ''; permissionTimeOut.value = ''; permissionTimeReturn.value = ''; permissionNotes.value = '';
			permissionFormWrap.hidden = true;
			loadPermissionRequests();
		}).catch(function(err){
			permissionMsg.hidden = false; permissionMsg.className = 'et-inline-msg et-inline-msg--error';
			permissionMsg.textContent = typeof err === 'string' ? err : 'تعذر إرسال الطلب.';
		}).then(function(){ permissionSubmitBtn.disabled = false; });
	});

	var permissionListLoading = document.getElementById('et-permission-list-loading');
	var permissionListEmpty = document.getElementById('et-permission-list-empty');
	var permissionListEl = document.getElementById('et-permission-list');

	function loadPermissionRequests(){
		permissionListLoading.hidden = false; permissionListEmpty.hidden = true; permissionListEl.innerHTML = '';
		apiFetch('/permission/requests?token=' + encodeURIComponent(state.token)).then(function(data){
			permissionListLoading.hidden = true;
			var items = data.requests || [];
			if(!items.length){ permissionListEmpty.hidden = false; return; }
			items.forEach(function(r){ permissionListEl.appendChild(buildPermissionCard(r)); });
		}).catch(function(){
			permissionListLoading.hidden = true; permissionListEmpty.hidden = false;
			permissionListEmpty.textContent = 'تعذر تحميل الطلبات.';
		});
	}

	function buildPermissionCard(r){
		var box = document.createElement('div');
		box.className = 'et-admin-task';
		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = r.perm_date + ' — من ' + r.time_out + (r.time_return ? (' إلى ' + r.time_return) : ' (وقت العودة غير محدد)');
		box.appendChild(title);
		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var badge = document.createElement('span');
		badge.className = perfBadgeClass(leaveStatusColor(r.status));
		badge.textContent = r.status_label;
		meta.appendChild(badge);
		box.appendChild(meta);
		if(r.reason){ var rs = document.createElement('div'); rs.className = 'et-task-desc'; rs.textContent = '🗒️ السبب: ' + r.reason; box.appendChild(rs); }
		if(r.notes){ var n = document.createElement('div'); n.className = 'et-task-desc'; n.textContent = '📝 ' + r.notes; box.appendChild(n); }
		if(r.status === 'rejected' && r.rejection_reason){ var rr = document.createElement('div'); rr.className = 'et-task-desc'; rr.textContent = '❌ سبب الرفض: ' + r.rejection_reason; box.appendChild(rr); }
		if(r.admin_notes){ var an = document.createElement('div'); an.className = 'et-task-desc'; an.textContent = '💬 ملاحظة الإدارة: ' + r.admin_notes; box.appendChild(an); }
		return box;
	}

	/** يبني قائمة "طلب مساعدة" المستقلة: يجلب كل مهام الموظف (وليس فقط المهام المشتركة مع زملاء)، ثم يبني
	 *  اختيار الزميل ونوع المساعدة تبعًا للمهمة المختارة — بدل الاضطرار لفتح المهمة نفسها أولاً. اختيار
	 *  الزميل يشمل كل موظفي المؤسسة (state.employees من /employees) بغض النظر عن كونهم أعضاء بالمهمة أصلاً،
	 *  حتى يقدر الموظف يطلب مساعدة أو يُحوّل الدور لأي زميل، ولو كانت مهمته فردية. */
	function loadHelpPanel(){
		helpFormWrap.hidden = true;
		helpNoTasksEl.hidden = true;
		apiFetch('/weekly-tasks?token=' + encodeURIComponent(state.token)).then(function(data){
			var all = [].concat(data.previous_pending || [], data.current || []);
			helpTasksData = all;
			if(!all.length){
				helpNoTasksEl.hidden = false;
				return;
			}
			helpFormWrap.hidden = false;
			helpTaskSelect.innerHTML = '';
			all.forEach(function(t){
				var opt = document.createElement('option');
				opt.value = t.id;
				opt.textContent = t.title + ' (' + t.week_start_date + ')';
				helpTaskSelect.appendChild(opt);
			});
			renderHelpPeerOptions();
		}).catch(function(){
			helpNoTasksEl.hidden = false;
			helpNoTasksEl.textContent = 'تعذر تحميل المهام، حاول مجددًا.';
		});
	}

	function renderHelpPeerOptions(){
		var task = helpTasksData.filter(function(t){ return String(t.id) === String(helpTaskSelect.value); })[0];
		helpPeerSelect.innerHTML = '';
		helpPendingBox.innerHTML = '';
		if(!task) return;
		state.employees.filter(function(e){ return String(e.id) !== String(state.employeeId); }).forEach(function(e){
			var opt = document.createElement('option'); opt.value = e.id; opt.textContent = e.name;
			helpPeerSelect.appendChild(opt);
		});
		(task.pending_help || []).forEach(function(h){
			var row = document.createElement('div');
			row.className = 'et-help-pending-row';
			var span = document.createElement('span');
			span.textContent = '🆘 ' + h.from_name + ' ← ' + h.to_name + ': ' + (h.message || '');
			row.appendChild(span);
			var resolveBtn = document.createElement('button');
			resolveBtn.type = 'button'; resolveBtn.textContent = 'تم الحل';
			resolveBtn.addEventListener('click', function(){
				apiFetch('/weekly-tasks/help/resolve', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: state.token, request_id: h.id })
				}).then(function(){ row.remove(); }).catch(function(){});
			});
			row.appendChild(resolveBtn);
			helpPendingBox.appendChild(row);
		});
	}
	helpTaskSelect.addEventListener('change', renderHelpPeerOptions);

	[['review','مراجعة'],['technical','مشكلة تقنية'],['data','بيانات ناقصة'],['other','أخرى']].forEach(function(o){
		var opt = document.createElement('option'); opt.value = o[0]; opt.textContent = o[1];
		helpTypeSelect.appendChild(opt);
	});

	helpSubmitBtn.addEventListener('click', function(){
		helpMsgEl.hidden = true;
		if(!helpTaskSelect.value || !helpPeerSelect.value) return;
		helpSubmitBtn.disabled = true;
		var fd = new FormData();
		fd.append('token', state.token);
		fd.append('task_id', helpTaskSelect.value);
		fd.append('to_employee_id', helpPeerSelect.value);
		fd.append('help_type', helpTypeSelect.value);
		fd.append('message', helpMessageInput.value);
		if(helpFileInput.files && helpFileInput.files.length){ fd.append('attachment', helpFileInput.files[0], helpFileInput.files[0].name); }
		apiFetch('/weekly-tasks/help/request', { method: 'POST', body: fd }).then(function(){
			helpMessageInput.value = '';
			helpFileInput.value = ''; helpFileNameEl.hidden = true;
			toast('تم إرسال طلب المساعدة.');
			loadHelpPanel();
		}).catch(function(err){
			helpMsgEl.hidden = false;
			helpMsgEl.className = 'et-inline-msg et-inline-msg--error';
			helpMsgEl.textContent = typeof err === 'string' ? err : 'تعذر إرسال الطلب، حاول مجددًا.';
		}).then(function(){ helpSubmitBtn.disabled = false; });
	});

	handoffSubmitBtn.addEventListener('click', function(){
		handoffMsgEl.hidden = true;
		if(!helpTaskSelect.value || !helpPeerSelect.value) return;
		handoffSubmitBtn.disabled = true;
		var fd2 = new FormData();
		fd2.append('token', state.token);
		fd2.append('task_id', helpTaskSelect.value);
		fd2.append('to_employee_id', helpPeerSelect.value);
		fd2.append('message', handoffMessageInput.value);
		if(handoffFileInput.files && handoffFileInput.files.length){ fd2.append('attachment', handoffFileInput.files[0], handoffFileInput.files[0].name); }
		apiFetch('/weekly-tasks/help/handoff', { method: 'POST', body: fd2 }).then(function(){
			handoffMessageInput.value = '';
			handoffFileInput.value = ''; handoffFileNameEl.hidden = true;
			toast('تم تسجيل إنجاز جزئك وتحويل الدور للزميل.');
			loadHelpPanel();
			if(tasksLoaded){ loadWeeklyTasks(); }
		}).catch(function(err){
			handoffMsgEl.hidden = false;
			handoffMsgEl.className = 'et-inline-msg et-inline-msg--error';
			handoffMsgEl.textContent = typeof err === 'string' ? err : 'تعذر تنفيذ العملية، حاول مجددًا.';
		}).then(function(){ handoffSubmitBtn.disabled = false; });
	});

	/** يبني عنصر تعليق واحد (يُستخدم لتعليقات المهام الأسبوعية وتعليقات المهام/التحديثات المرسلة معًا) */
	function buildReplyCommentEl(author, message, date){
		var el = document.createElement('div');
		el.className = 'et-admin-comment';
		var b = document.createElement('b');
		b.textContent = author + ': ';
		el.appendChild(b);
		el.appendChild(document.createTextNode(message));
		var span = document.createElement('span');
		span.textContent = date;
		el.appendChild(span);
		return el;
	}

	function buildMyUpdateReplyCard(u){
		var box = document.createElement('div');
		box.className = 'et-admin-task';

		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = 'تحديث يوم ' + u.update_date;
		box.appendChild(title);

		var summary = document.createElement('div');
		summary.className = 'et-task-desc';
		summary.textContent = u.achievements || '—';
		box.appendChild(summary);

		var commentsBox = document.createElement('div');
		commentsBox.className = 'et-admin-comments';
		(u.comments || []).forEach(function(c){ commentsBox.appendChild(buildReplyCommentEl(c.author, c.message, c.date)); });
		box.appendChild(commentsBox);

		return box;
	}

	/** تحمّل تحديثات الموظف الأخيرة وتعرض فقط ما وصله عليه تعليق من الإدارة (📨 ردود الإدارة) */
	function loadMyUpdateReplies(){
		repliesLoading.hidden = false;
		repliesEmpty.hidden = true;
		repliesList.innerHTML = '';
		apiFetch('/my-updates?token=' + encodeURIComponent(state.token)).then(function(data){
			repliesLoading.hidden = true;
			var withComments = (data.updates || []).filter(function(u){ return u.comments && u.comments.length; });
			if(repliesCountBadge){
				if(withComments.length > 0){ repliesCountBadge.hidden = false; repliesCountBadge.textContent = withComments.length; }
				else { repliesCountBadge.hidden = true; }
			}
			if(!withComments.length){ repliesEmpty.hidden = false; return; }
			withComments.forEach(function(u){ repliesList.appendChild(buildMyUpdateReplyCard(u)); });
		}).catch(function(){
			repliesLoading.hidden = true;
			repliesEmpty.hidden = false;
			repliesEmpty.textContent = 'تعذر تحميل الردود، حاول مجددًا.';
		});
	}

	/* ---------- مستوى الأداء الشهري (مشترك بين واجهة الموظف وواجهة الإدارة) ---------- */

	function perfBadgeClass(color){ return 'et-perf-badge et-perf-badge--' + color; }
	function perfBarColor(color){
		if(color === 'green') return '#1a7a41';
		if(color === 'orange') return '#b06a00';
		if(color === 'red') return '#b3261e';
		return '#c7cbd1';
	}
	function perfTipText(perf){
		if(perf.overall_score === null) return 'لا توجد بيانات كافية بعد لحساب مستوى الأداء لهذا الشهر.';
		if(perf.level_color === 'green') return 'أداء ممتاز 👏 استمر على نفس الوتيرة في إنجاز المهام بوقتها وإرسال تحديثك اليومي بانتظام.';
		if(perf.level_color === 'orange') return 'أداء جيد بشكل عام، وفيه مجال للتحسين. حاول إنجاز المهام المتأخرة بأسرع وقت، والحرص على إرسال التحديث اليومي كل يوم عمل.';
		return 'المستوى هذا الشهر يحتاج تحسين ملحوظ. ركّز على إنجاز مهامك في موعدها، وأرسل تحديثك اليومي بانتظام، وحاول تقليل المشاكل المتكررة.';
	}

	function buildPerformanceCard(perf, showName){
		var card = document.createElement('div');
		card.className = 'et-perf-card';

		var head = document.createElement('div');
		head.className = 'et-perf-head';
		if(showName){
			var nameEl = document.createElement('div');
			nameEl.className = 'et-perf-name';
			nameEl.textContent = perf.employee_name;
			head.appendChild(nameEl);
		}
		var scoreWrap = document.createElement('div');
		scoreWrap.style.display = 'flex'; scoreWrap.style.alignItems = 'center'; scoreWrap.style.gap = '10px';
		var scoreEl = document.createElement('div');
		scoreEl.className = 'et-perf-score';
		scoreEl.textContent = perf.overall_score !== null ? (perf.overall_score + '٪') : '—';
		var badge = document.createElement('span');
		badge.className = perfBadgeClass(perf.level_color);
		badge.textContent = perf.level;
		scoreWrap.appendChild(scoreEl);
		scoreWrap.appendChild(badge);
		head.appendChild(scoreWrap);
		card.appendChild(head);

		var bar = document.createElement('div');
		bar.className = 'et-perf-bar';
		var fill = document.createElement('div');
		fill.className = 'et-perf-bar-fill';
		fill.style.width = (perf.overall_score !== null ? perf.overall_score : 0) + '%';
		fill.style.background = perfBarColor(perf.level_color);
		bar.appendChild(fill);
		card.appendChild(bar);

		var grid = document.createElement('div');
		grid.className = 'et-perf-breakdown';
		var b = perf.breakdown;
		function metric(label, value){
			var m = document.createElement('div'); m.className = 'et-perf-metric';
			var l = document.createElement('div'); l.className = 'et-perf-metric-label'; l.textContent = label;
			var v = document.createElement('div'); v.className = 'et-perf-metric-value'; v.textContent = value;
			m.appendChild(l); m.appendChild(v);
			return m;
		}
		grid.appendChild(metric('المهام في وقتها', b.tasks.total > 0 ? (b.tasks.on_time + ' من ' + b.tasks.total + ' (' + b.tasks.score + '٪)') : 'لا توجد مهام مستحقة'));
		grid.appendChild(metric('الانتظام اليومي', b.consistency.expected_days > 0 ? (b.consistency.submitted_days + ' من ' + b.consistency.expected_days + ' يوم') : '—'));
		grid.appendChild(metric('تحديثات بدون مشاكل', b.quality.total_updates > 0 ? ((b.quality.total_updates - b.quality.issue_updates) + ' من ' + b.quality.total_updates) : '—'));
		card.appendChild(grid);

		var tip = document.createElement('div');
		tip.className = 'et-perf-tip';
		tip.textContent = perfTipText(perf);
		card.appendChild(tip);

		return card;
	}

	function currentMonthValue(){
		var now = new Date();
		return now.getFullYear() + '-' + ('0' + (now.getMonth() + 1)).slice(-2);
	}

	perfMonthInput.value = currentMonthValue();
	perfMonthInput.max = currentMonthValue();

	function loadMyPerformance(){
		perfLoading.hidden = false;
		perfContent.innerHTML = '';
		var parts = (perfMonthInput.value || currentMonthValue()).split('-');
		var qs = 'token=' + encodeURIComponent(state.token) + '&year=' + parts[0] + '&month=' + parseInt(parts[1], 10);
		apiFetch('/my-performance?' + qs).then(function(perf){
			perfLoading.hidden = true;
			perfContent.innerHTML = '';
			perfContent.appendChild(buildPerformanceCard(perf, false));
		}).catch(function(){
			perfLoading.hidden = true;
			perfContent.innerHTML = '<div class="et-empty">تعذر تحميل بيانات الأداء.</div>';
		});
	}
	perfMonthInput.addEventListener('change', loadMyPerformance);

	function updateTasksBadge(){
		var pendingCount = tasksWrap.querySelectorAll('.et-task-item:not(.et-task-item--done)').length;
		if(pendingCount > 0){
			tasksCountBadge.hidden = false;
			tasksCountBadge.textContent = pendingCount;
		} else {
			tasksCountBadge.hidden = true;
		}
	}

	/** خريطة سير عمل مشروع، بشكل مبسّط وللقراءة فقط، تُعرض للموظف داخل بطاقة مهمته (بدون أزرار تعديل) */
	function renderEmployeeProjectChain(container, chain){
		container.innerHTML = '';
		if(!chain || !chain.length){ container.textContent = 'لا توجد مهام في هذا المشروع.'; return; }
		chain.forEach(function(node, idx){
			var el = document.createElement('div');
			el.className = 'et-chain-node et-chain-node--' + node.node_state;
			el.style.marginBottom = '6px';

			var top = document.createElement('div');
			top.className = 'et-chain-node-top';
			var titleEl = document.createElement('div');
			titleEl.className = 'et-chain-node-title';
			titleEl.textContent = (idx + 1) + '. ' + node.title;
			var badge = document.createElement('span');
			badge.className = 'et-chain-node-badge et-chain-node-badge--' + node.node_state;
			badge.textContent = node.node_state === 'done' ? '✓ مكتملة' : node.node_state === 'in_progress' ? 'قيد التنفيذ' : node.node_state === 'stuck' ? '⚠ متوقفة' : node.node_state === 'blocked' ? 'معلّقة' : 'لم تبدأ';
			top.appendChild(titleEl);
			top.appendChild(badge);
			el.appendChild(top);

			var metaEl = document.createElement('div');
			metaEl.className = 'et-chain-node-meta';
			var names = (node.members && node.members.length) ? node.members.map(function(m){ return m.name + ' ' + m.progress_percent + '٪'; }).join(' · ') : node.employee_name;
			metaEl.textContent = '👤 ' + names;
			el.appendChild(metaEl);

			if(node.node_reason){
				var reasonEl = document.createElement('div');
				reasonEl.className = 'et-chain-node-reason';
				reasonEl.textContent = node.node_state === 'stuck' ? ('⚠ ' + node.node_reason) : node.node_reason;
				el.appendChild(reasonEl);
			}
			container.appendChild(el);
			if(idx < chain.length - 1){
				var arrow = document.createElement('div');
				arrow.className = 'et-chain-arrow';
				arrow.textContent = '↓';
				container.appendChild(arrow);
			}
		});
	}

	function buildTaskItem(task){
		var li = document.createElement('li');
		// "منجزة من جهتي" لا تعني بالضرورة "منجزة نهائيًا" (task.status==='done' يعني اعتماد الإدارة النهائي
		// فقط) — بمهمة مشتركة، نصيبي قد يصل 100٪ بينما المهمة نفسها لا تزال 'review' (بانتظار الطرف الآخر
		// أو اعتماد الإدارة). لو ربطنا صندوق الاختيار بـ task.status==='done' فقط، يظهر للموظف "غير مؤشَّر"
		// فور تسجيل إنجازه رغم نجاح الطلب فعليًا — فيظن أن ضغطته لم تُسجَّل ويضغط مجددًا بلا أي أثر إضافي
		// (لأن الخادم يتجاهل عمدًا تكرار "الوصول لـ100٪" لنفس الموظف لتفادي تكرار البريد/الإشعار)، فيبدو له
		// وكأن شيئًا لا يعمل. الصحيح: نعرض الصندوق كمؤشَّر إن كان نصيبي أنا تحديدًا قد وصل 100٪ (سواء كانت
		// حالة المهمة الكلية 'review' بانتظار الاعتماد أو 'done' بعد الاعتماد)، بغض النظر عن نصيب الآخرين.
		var myMember = (task.members || []).filter(function(m){ return m.is_you; })[0];
		var myDone = myMember ? (myMember.progress_percent >= 100) : (task.status === 'done');
		li.className = 'et-task-item' + (myDone ? ' et-task-item--done' : '');
		li.dataset.id = task.id;

		var checkbox = document.createElement('input');
		checkbox.type = 'checkbox';
		checkbox.checked = myDone;
		checkbox.addEventListener('change', function(){
			var completed = checkbox.checked;
			li.classList.toggle('et-task-item--done', completed);
			apiFetch('/weekly-tasks/complete', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: state.token, task_id: task.id, completed: completed ? '1' : '0' })
			}).then(function(){
				updateTasksBadge();
				// تأكيد صريح للموظف أن إنجازه تسجّل (بدل الاكتفاء بخط فوق العنوان قد لا يلاحظه) —
				// ثم إعادة تحميل القائمة فورًا حتى تظهر شارة "بانتظار الاعتماد"، أو تختفي المهمة تمامًا
				// من القائمة لو كانت هذه آخر خطوة واعتمدتها الإدارة مسبقًا بشكل تلقائي.
				if(completed){ toast('تم تسجيل إنجازك — بانتظار اعتماد الإدارة النهائي.'); }
				loadWeeklyTasks();
			}).catch(function(){
				checkbox.checked = !completed;
				li.classList.toggle('et-task-item--done', !completed);
			});
		});

		var body = document.createElement('div');
		body.className = 'et-task-body';
		var title = document.createElement('div');
		title.className = 'et-task-title';
		title.textContent = task.title;
		body.appendChild(title);
		if(task.description){
			var desc = document.createElement('div');
			desc.className = 'et-task-desc';
			desc.textContent = task.description;
			body.appendChild(desc);
		}
		if(task.priority_label){
			var meta = document.createElement('div');
			meta.className = 'et-task-meta';
			var pill = document.createElement('span');
			pill.className = 'et-priority-pill et-priority-pill--' + (task.priority || 'medium');
			pill.textContent = task.priority_label;
			meta.appendChild(pill);
			if(task.is_team_task){
				var teamPill = document.createElement('span');
				teamPill.className = 'et-team-pill';
				teamPill.textContent = '👥 مهمة جماعية';
				meta.appendChild(teamPill);
			}
			body.appendChild(meta);
		}

		if(task.urgency){
			var urgBadge = document.createElement('span');
			urgBadge.className = 'et-urgency-badge et-urgency-badge--' + task.urgency.level;
			urgBadge.textContent = '⏰ ' + task.urgency.label;
			body.appendChild(urgBadge);
		}
		if(task.status === 'review'){
			var reviewBadge = document.createElement('div');
			reviewBadge.className = 'et-review-badge';
			reviewBadge.textContent = '🏷 بانتظار اعتماد الإدارة النهائي';
			body.appendChild(reviewBadge);
		}

		// شريط نسبة الإنجاز الفعلي للمهمة (بدل "الحالة" وحدها) — لمهمة جماعية هذا متوسط كل الأعضاء
		var progress = task.progress_percent || 0;
		var progWrap = document.createElement('div');
		progWrap.className = 'et-task-progress-wrap';
		var progBar = document.createElement('div');
		progBar.className = 'et-task-progress-bar';
		var progFill = document.createElement('div');
		progFill.className = 'et-task-progress-fill';
		progFill.style.width = progress + '%';
		progBar.appendChild(progFill);
		var progLabel = document.createElement('div');
		progLabel.className = 'et-task-progress-label';
		progLabel.textContent = progress + '٪';
		progWrap.appendChild(progBar);
		progWrap.appendChild(progLabel);
		body.appendChild(progWrap);

		// شارة المشروع: هذه المهمة خطوة ضمن سلسلة عمل متسلسلة — بالضغط عليها تظهر خريطة السلسلة كاملة للموظف
		if(task.project){
			var projectBadge = document.createElement('button');
			projectBadge.type = 'button';
			projectBadge.className = 'et-project-badge-inline';
			projectBadge.textContent = '🗺️ ضمن مشروع: ' + task.project.title;
			var projectChainBox = document.createElement('div');
			projectChainBox.className = 'et-task-timeline';
			projectChainBox.hidden = true;
			var projectChainLoaded = false;
			projectBadge.addEventListener('click', function(){
				projectChainBox.hidden = !projectChainBox.hidden;
				if(!projectChainBox.hidden && !projectChainLoaded){
					projectChainBox.innerHTML = 'جارِ التحميل…';
					apiFetch('/my-project-chain?token=' + encodeURIComponent(state.token) + '&project_id=' + task.project.id).then(function(data){
						projectChainLoaded = true;
						renderEmployeeProjectChain(projectChainBox, data.chain);
					}).catch(function(){ projectChainBox.textContent = 'تعذر تحميل خريطة المشروع.'; });
				}
			});
			body.appendChild(projectBadge);
			body.appendChild(projectChainBox);
		}

		// لمهمة جماعية: نعرض نسبة كل عضو من الفريق على حدة، ونميّز مساهمة الموظف نفسه
		if(task.is_team_task && task.members && task.members.length){
			var teamBox = document.createElement('div');
			teamBox.className = 'et-team-members';
			task.members.forEach(function(m){
				var row = document.createElement('div');
				row.className = 'et-team-member-row' + (m.is_you ? ' et-team-member-row--you' : '');
				var nameEl = document.createElement('span');
				nameEl.className = 'et-team-member-name';
				nameEl.textContent = (m.is_you ? 'أنت' : m.name) + (m.role_label ? ' · ' + m.role_label : '');
				var barWrap = document.createElement('div');
				barWrap.className = 'et-team-member-bar';
				var barFill = document.createElement('div');
				barFill.className = 'et-team-member-bar-fill';
				barFill.style.width = (m.progress_percent || 0) + '%';
				barWrap.appendChild(barFill);
				var pctEl = document.createElement('span');
				pctEl.className = 'et-team-member-pct';
				pctEl.textContent = (m.progress_percent || 0) + '٪';
				row.appendChild(nameEl);
				row.appendChild(barWrap);
				row.appendChild(pctEl);
				teamBox.appendChild(row);
			});
			body.appendChild(teamBox);
		}

		// صف مضغوط من أزرار الوصول السريع لباقي تفاصيل المهمة (Checklist/مرفقات) — بدل عرضها دائمًا
		// بشكل مفتوح ومزدحم، تُطوى افتراضيًا وتُفتح عند الحاجة أو تلقائيًا لو فيها محتوى فعلًا
		var extrasRow = document.createElement('div');
		extrasRow.className = 'et-extras-row';
		body.appendChild(extrasRow);

		// Checklist فرعي داخل المهمة — بنود صح/خطأ منفصلة عن نسبة الإنجاز العامة
		var checklistToggle = document.createElement('button');
		checklistToggle.type = 'button';
		checklistToggle.className = 'et-extras-toggle';
		extrasRow.appendChild(checklistToggle);
		var checklistBox = document.createElement('div');
		checklistBox.className = 'et-checklist';
		checklistBox.hidden = true;
		var checklistItemsWrap = document.createElement('div');
		checklistBox.appendChild(checklistItemsWrap);
		function updateChecklistToggleLabel(items){
			var done = items.filter(function(i){ return i.done; }).length;
			checklistToggle.textContent = '✅ قائمة الإنجاز (' + done + '/' + items.length + ')';
		}
		function renderChecklist(items){
			checklistItemsWrap.innerHTML = '';
			updateChecklistToggleLabel(items);
			items.forEach(function(it){
				var row = document.createElement('div');
				row.className = 'et-checklist-item' + (it.done ? ' et-checklist-item--done' : '');
				var cb = document.createElement('input');
				cb.type = 'checkbox'; cb.checked = it.done;
				cb.addEventListener('change', function(){
					apiFetch('/weekly-tasks/checklist/toggle', {
						method: 'POST', headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ token: state.token, task_id: task.id, item_id: it.id, done: cb.checked ? '1' : '' })
					}).then(function(res){ task.checklist = res.items; renderChecklist(res.items); }).catch(function(){});
				});
				var span = document.createElement('span'); span.textContent = it.text;
				row.appendChild(cb); row.appendChild(span);
				checklistItemsWrap.appendChild(row);
			});
		}
		renderChecklist(task.checklist || []);
		var checklistAddRow = document.createElement('div');
		checklistAddRow.className = 'et-checklist-add-row';
		var checklistInput = document.createElement('input');
		checklistInput.type = 'text'; checklistInput.placeholder = 'أضف بندًا جديدًا…';
		var checklistAddBtn = document.createElement('button');
		checklistAddBtn.type = 'button'; checklistAddBtn.textContent = 'إضافة';
		checklistAddBtn.addEventListener('click', function(){
			var text = checklistInput.value.trim();
			if(!text) return;
			apiFetch('/weekly-tasks/checklist/add', {
				method: 'POST', headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: state.token, task_id: task.id, text: text })
			}).then(function(res){ task.checklist = res.items; renderChecklist(res.items); checklistInput.value = ''; }).catch(function(){});
		});
		checklistAddRow.appendChild(checklistInput);
		checklistAddRow.appendChild(checklistAddBtn);
		checklistBox.appendChild(checklistAddRow);
		checklistToggle.addEventListener('click', function(){ checklistBox.hidden = !checklistBox.hidden; });
		checklistBox.hidden = !(task.checklist && task.checklist.length); // تُفتح تلقائيًا لو فيها بنود موجودة أصلًا
		body.appendChild(checklistBox);

		// مرفقات مستقلة على مستوى المهمة (اسم + رابط)، منفصلة عن مرفقات التحديث اليومي
		var attachToggle = document.createElement('button');
		attachToggle.type = 'button';
		attachToggle.className = 'et-extras-toggle';
		extrasRow.appendChild(attachToggle);
		var attachBox = document.createElement('div');
		attachBox.className = 'et-task-attachments';
		attachBox.hidden = true;
		var attachRowsWrap = document.createElement('div');
		attachBox.appendChild(attachRowsWrap);
		function renderAttachments(items){
			attachRowsWrap.innerHTML = '';
			attachToggle.textContent = '📎 المرفقات (' + (items || []).length + ')';
			(items || []).forEach(function(a){
				var row = document.createElement('div');
				row.className = 'et-task-attachment-row';
				var link = document.createElement('a');
				link.href = a.url; link.target = '_blank'; link.rel = 'noopener'; link.textContent = a.name;
				row.appendChild(link);
				attachRowsWrap.appendChild(row);
			});
		}
		renderAttachments(task.attachments || []);
		var attachAddRow = document.createElement('div');
		attachAddRow.className = 'et-attachment-add-row';
		var attachNameInput = document.createElement('input');
		attachNameInput.type = 'text'; attachNameInput.placeholder = 'اسم المرفق';
		var attachUrlInput = document.createElement('input');
		attachUrlInput.type = 'text'; attachUrlInput.placeholder = 'رابط المرفق (https://...)';
		var attachAddBtn = document.createElement('button');
		attachAddBtn.type = 'button'; attachAddBtn.textContent = 'إضافة';
		attachAddBtn.addEventListener('click', function(){
			var name = attachNameInput.value.trim(), url = attachUrlInput.value.trim();
			if(!name || !url) return;
			apiFetch('/weekly-tasks/attachments/add', {
				method: 'POST', headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: state.token, task_id: task.id, name: name, url: url })
			}).then(function(res){ task.attachments = res.attachments; renderAttachments(res.attachments); attachNameInput.value=''; attachUrlInput.value=''; })
			.catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر إضافة المرفق.'); });
		});
		attachAddRow.appendChild(attachNameInput);
		attachAddRow.appendChild(attachUrlInput);
		attachAddRow.appendChild(attachAddBtn);
		attachBox.appendChild(attachAddRow);
		attachToggle.addEventListener('click', function(){ attachBox.hidden = !attachBox.hidden; });
		attachBox.hidden = !(task.attachments && task.attachments.length);
		body.appendChild(attachBox);

		// طلبات المساعدة المعلّقة على هذه المهمة (موجّهة لزميل محدد) — تبقى ظاهرة دائمًا لأنها تحتاج إجراء
		if(task.pending_help && task.pending_help.length){
			var helpPendingBox = document.createElement('div');
			helpPendingBox.className = 'et-help-pending';
			task.pending_help.forEach(function(h){
				var row = document.createElement('div');
				row.className = 'et-help-pending-row';
				var span = document.createElement('span');
				span.textContent = '🆘 ' + h.from_name + ' ← ' + h.to_name + ': ' + (h.message || '');
				row.appendChild(span);
				var resolveBtn = document.createElement('button');
				resolveBtn.type = 'button'; resolveBtn.textContent = 'تم الحل';
				resolveBtn.addEventListener('click', function(){
					apiFetch('/weekly-tasks/help/resolve', {
						method: 'POST', headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ token: state.token, request_id: h.id })
					}).then(function(){ row.remove(); }).catch(function(){});
				});
				row.appendChild(resolveBtn);
				helpPendingBox.appendChild(row);
			});
			body.appendChild(helpPendingBox);
		}

		// طلب مساعدة موجّه لزميل محدد بهذه المهمة (بدل Checkbox عام "أحتاج مساعدة") — ضمن نفس صف الأزرار المضغوط.
		// يعمل على أي مهمة من مهام الموظف، وليس فقط المهام المشتركة أصلاً — الزميل المختار قد لا يكون عضوًا
		// بالمهمة بعد، وهذا مقصود (طلب المساعدة لا يُضيفه كعضو، فقط يُبلغه).
		{
			var helpToggle = document.createElement('button');
			helpToggle.type = 'button';
			helpToggle.className = 'et-extras-toggle et-extras-toggle--warn';
			helpToggle.textContent = '🆘 طلب مساعدة';
			extrasRow.appendChild(helpToggle);
			var helpForm = document.createElement('div');
			helpForm.className = 'et-help-form';
			helpForm.hidden = true;

			var helpPeerLabel = document.createElement('label'); helpPeerLabel.textContent = 'اطلب المساعدة من';
			var helpPeerSelect = document.createElement('select');
			state.employees.filter(function(e){ return String(e.id) !== String(state.employeeId); }).forEach(function(e){
				var opt = document.createElement('option'); opt.value = e.id; opt.textContent = e.name;
				helpPeerSelect.appendChild(opt);
			});
			var helpTypeLabel = document.createElement('label'); helpTypeLabel.textContent = 'نوع المساعدة';
			var helpTypeSelect = document.createElement('select');
			[['review','مراجعة'],['technical','مشكلة تقنية'],['data','بيانات ناقصة'],['other','أخرى']].forEach(function(o){
				var opt = document.createElement('option'); opt.value = o[0]; opt.textContent = o[1];
				helpTypeSelect.appendChild(opt);
			});
			var helpMsgLabel = document.createElement('label'); helpMsgLabel.textContent = 'رسالة';
			var helpMsgInput = document.createElement('textarea'); helpMsgInput.placeholder = 'وضّح المطلوب…';
			var helpSubmitBtn = document.createElement('button');
			helpSubmitBtn.type = 'button'; helpSubmitBtn.textContent = 'إرسال الطلب';
			helpSubmitBtn.addEventListener('click', function(){
				helpSubmitBtn.disabled = true;
				apiFetch('/weekly-tasks/help/request', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: state.token, task_id: task.id, to_employee_id: helpPeerSelect.value, help_type: helpTypeSelect.value, message: helpMsgInput.value })
				}).then(function(){
					helpForm.hidden = true; helpMsgInput.value = '';
					toast('تم إرسال طلب المساعدة.');
				}).catch(function(){}).then(function(){ helpSubmitBtn.disabled = false; });
			});
			helpForm.appendChild(helpPeerLabel); helpForm.appendChild(helpPeerSelect);
			helpForm.appendChild(helpTypeLabel); helpForm.appendChild(helpTypeSelect);
			helpForm.appendChild(helpMsgLabel); helpForm.appendChild(helpMsgInput);
			helpForm.appendChild(helpSubmitBtn);
			helpToggle.addEventListener('click', function(){ helpForm.hidden = !helpForm.hidden; });
			body.appendChild(helpForm);
		}

		// آخر تحديث مرفوع على هذه المهمة تحديدًا (لا التحديث اليومي العام)
		var latestBox = document.createElement('div');
		latestBox.className = 'et-task-latest';
		latestBox.hidden = !task.latest_update;
		body.appendChild(latestBox);
		function renderLatest(u){
			latestBox.innerHTML = '';
			if(!u){ latestBox.hidden = true; return; }
			latestBox.hidden = false;
			if(u.work_status_label){
				var statusLine = document.createElement('div');
				var statusBadge = document.createElement('span');
				statusBadge.className = 'et-work-status-badge et-work-status-badge--' + (u.work_status || 'in_progress');
				statusBadge.textContent = u.work_status_label;
				statusLine.appendChild(statusBadge);
				latestBox.appendChild(statusLine);
			}
			var line1 = document.createElement('div');
			var b1 = document.createElement('b'); b1.textContent = 'العمل الحالي: ';
			line1.appendChild(b1);
			line1.appendChild(document.createTextNode(u.current_work || '—'));
			latestBox.appendChild(line1);
			if(u.has_problem && u.problem_description){
				var line2 = document.createElement('div');
				var flag = document.createElement('span'); flag.className='et-task-latest-flag'; flag.textContent = '⚠️ مشكلة: ';
				line2.appendChild(flag);
				line2.appendChild(document.createTextNode(u.problem_description));
				latestBox.appendChild(line2);
			}
			if(u.needs_help && u.help_description){
				var line3 = document.createElement('div');
				var flag2 = document.createElement('span'); flag2.className='et-task-latest-flag'; flag2.textContent = '🆘 تحتاج مساعدة: ';
				line3.appendChild(flag2);
				line3.appendChild(document.createTextNode(u.help_description));
				latestBox.appendChild(line3);
			}
			var dateLine = document.createElement('div');
			dateLine.style.color = 'var(--et-muted)'; dateLine.style.marginTop='3px'; dateLine.style.fontSize='10.5px';
			dateLine.textContent = u.date;
			latestBox.appendChild(dateLine);
		}
		renderLatest(task.latest_update);

		// زر "عرض السجل" يفتح Timeline كل تحديثات هذه المهمة تسلسليًا
		var timelineToggle = document.createElement('button');
		timelineToggle.type = 'button';
		timelineToggle.className = 'et-task-timeline-toggle';
		timelineToggle.textContent = 'عرض سجل التحديثات';
		var timelineBox = document.createElement('div');
		timelineBox.className = 'et-task-timeline';
		timelineBox.hidden = true;
		var timelineLoaded = false;
		timelineToggle.addEventListener('click', function(){
			timelineBox.hidden = !timelineBox.hidden;
			timelineToggle.textContent = timelineBox.hidden ? 'عرض سجل التحديثات' : 'إخفاء سجل التحديثات';
			if(!timelineBox.hidden && !timelineLoaded){
				timelineBox.innerHTML = 'جارِ التحميل…';
				apiFetch('/weekly-tasks/timeline?token=' + encodeURIComponent(state.token) + '&task_id=' + task.id).then(function(data){
					timelineLoaded = true;
					timelineBox.innerHTML = '';
					var updates = data.updates || [];
					if(!updates.length){ timelineBox.textContent = 'لا يوجد تحديثات بعد.'; return; }
					updates.forEach(function(u){
						var item = document.createElement('div');
						item.className = 'et-task-timeline-item';
						var b = document.createElement('b'); b.textContent = u.progress_percent + '٪ — ' + (u.work_status_label || '') + ' — ';
						item.appendChild(b);
						item.appendChild(document.createTextNode((u.current_work || u.achievements || '') + ' · ' + u.date));
						timelineBox.appendChild(item);
					});
				}).catch(function(){ timelineBox.textContent = 'تعذر تحميل السجل.'; });
			}
		});
		body.appendChild(timelineToggle);
		body.appendChild(timelineBox);

		// زر + نموذج "إضافة تحديث": بدل تغيير الحالة فقط، الموظف يرفع نسبة إنجاز + منجز + عمل حالي + مشكلة/مساعدة
		var updateToggle = document.createElement('button');
		updateToggle.type = 'button';
		updateToggle.className = 'et-task-update-toggle';
		updateToggle.textContent = '➕ إضافة تحديث';

		var form = document.createElement('div');
		form.className = 'et-task-update-form';
		form.hidden = true;

		var progInputLabel = document.createElement('label');
		progInputLabel.textContent = 'نسبة الإنجاز';
		var progInputRow = document.createElement('div');
		progInputRow.style.display = 'flex'; progInputRow.style.alignItems = 'center'; progInputRow.style.gap = '8px';
		var progInput = document.createElement('input');
		progInput.type = 'range'; progInput.min = '0'; progInput.max = '100'; progInput.step = '5';
		progInput.value = progress;
		var progInputVal = document.createElement('span');
		progInputVal.style.fontWeight = '700'; progInputVal.style.fontSize = '12.5px'; progInputVal.style.minWidth = '32px';
		progInputVal.textContent = progress + '٪';
		progInput.addEventListener('input', function(){ progInputVal.textContent = progInput.value + '٪'; });
		progInputRow.appendChild(progInput);
		progInputRow.appendChild(progInputVal);

		var statusLabel = document.createElement('label'); statusLabel.textContent = 'حالة العمل الآن';
		var statusSelect = document.createElement('select');
		statusSelect.className = 'et-work-status-select';
		WORK_STATUS_OPTS.forEach(function(opt){
			var o = document.createElement('option'); o.value = opt[0]; o.textContent = opt[1];
			statusSelect.appendChild(o);
		});
		statusSelect.value = 'in_progress';
		statusSelect.addEventListener('change', function(){
			if(statusSelect.value === 'problem'){ probCheck.checked = true; probInput.hidden = false; }
			if(statusSelect.value === 'need_help'){ helpCheck.checked = true; helpInput.hidden = false; }
		});

		var achLabel = document.createElement('label'); achLabel.textContent = 'ما الذي أنجزته؟';
		var achInput = document.createElement('textarea'); achInput.placeholder = 'مثال: جهزت الجزء الأول من الأسئلة';

		var curLabel = document.createElement('label'); curLabel.textContent = 'ما الذي تعمل عليه الآن؟';
		var curInput = document.createElement('textarea'); curInput.placeholder = 'مثال: أراجع الأسئلة النهائية';

		var probRow = document.createElement('div'); probRow.className = 'et-task-update-checkbox-row';
		var probCheck = document.createElement('input'); probCheck.type = 'checkbox'; probCheck.id = 'et-tu-prob-' + task.id;
		var probLabel = document.createElement('label'); probLabel.setAttribute('for', probCheck.id); probLabel.style.margin='0'; probLabel.textContent = 'هل ظهرت مشكلة؟';
		probRow.appendChild(probCheck); probRow.appendChild(probLabel);
		var probInput = document.createElement('textarea'); probInput.placeholder = 'صف المشكلة…'; probInput.hidden = true;
		probCheck.addEventListener('change', function(){ probInput.hidden = !probCheck.checked; });

		var helpRow = document.createElement('div'); helpRow.className = 'et-task-update-checkbox-row';
		var helpCheck = document.createElement('input'); helpCheck.type = 'checkbox'; helpCheck.id = 'et-tu-help-' + task.id;
		var helpLabel = document.createElement('label'); helpLabel.setAttribute('for', helpCheck.id); helpLabel.style.margin='0'; helpLabel.textContent = 'تحتاج شخصًا آخر يساعدك؟';
		helpRow.appendChild(helpCheck); helpRow.appendChild(helpLabel);
		var helpInput = document.createElement('textarea'); helpInput.placeholder = 'ما المساعدة المطلوبة ومن؟'; helpInput.hidden = true;
		helpCheck.addEventListener('change', function(){ helpInput.hidden = !helpCheck.checked; });

		var submitBtn = document.createElement('button');
		submitBtn.type = 'button';
		submitBtn.className = 'et-task-update-submit';
		submitBtn.textContent = 'إرسال التحديث';

		var formMsg = document.createElement('div');
		formMsg.className = 'et-task-update-msg';

		submitBtn.addEventListener('click', function(){
			submitBtn.disabled = true;
			formMsg.textContent = '';
			apiFetch('/weekly-tasks/update', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({
					token: state.token,
					task_id: task.id,
					progress_percent: progInput.value,
					work_status: statusSelect.value,
					achievements: achInput.value,
					current_work: curInput.value,
					has_problem: probCheck.checked ? '1' : '',
					problem_description: probInput.value,
					needs_help: helpCheck.checked ? '1' : '',
					help_description: helpInput.value
				})
			}).then(function(res){
				var newProgress = parseInt(res.progress_percent, 10) || 0;
				progFill.style.width = newProgress + '%';
				progLabel.textContent = newProgress + '٪';
				renderLatest({
					current_work: curInput.value,
					work_status: statusSelect.value,
					work_status_label: WORK_STATUS_LABELS[statusSelect.value] || '',
					has_problem: probCheck.checked,
					problem_description: probInput.value,
					needs_help: helpCheck.checked,
					help_description: helpInput.value,
					date: 'الآن'
				});
				timelineLoaded = false; // نجبر إعادة تحميل السجل عند فتحه لاحقًا حتى يظهر هذا التحديث
				if(res.status === 'done'){
					checkbox.checked = true;
					li.classList.add('et-task-item--done');
					updateTasksBadge();
				}
				form.hidden = true;
				updateToggle.textContent = '➕ إضافة تحديث';
				achInput.value = ''; curInput.value = ''; probInput.value = ''; helpInput.value = '';
				probCheck.checked = false; probInput.hidden = true;
				helpCheck.checked = false; helpInput.hidden = true;
				statusSelect.value = 'in_progress';
			}).catch(function(err){
				formMsg.style.color = '#b3261e';
				formMsg.textContent = typeof err === 'string' ? err : 'تعذر إرسال التحديث، حاول مجددًا.';
			}).then(function(){ submitBtn.disabled = false; });
		});

		form.appendChild(progInputLabel);
		form.appendChild(progInputRow);
		form.appendChild(statusLabel);
		form.appendChild(statusSelect);
		form.appendChild(achLabel);
		form.appendChild(achInput);
		form.appendChild(curLabel);
		form.appendChild(curInput);
		form.appendChild(probRow);
		form.appendChild(probInput);
		form.appendChild(helpRow);
		form.appendChild(helpInput);
		form.appendChild(submitBtn);
		form.appendChild(formMsg);

		updateToggle.addEventListener('click', function(){
			form.hidden = !form.hidden;
			updateToggle.textContent = form.hidden ? '➕ إضافة تحديث' : '➖ إخفاء نموذج التحديث';
		});

		body.appendChild(updateToggle);
		body.appendChild(form);

		li.appendChild(checkbox);
		li.appendChild(body);
		return li;
	}

	var DAY_ORDER = ['sunday','monday','tuesday','wednesday','thursday'];

	/** يجمع مهام الأسبوع الحالي في مجموعات حسب اليوم (الأحد←الخميس)، وأي مهمة بلا يوم محدد تظهر أخيرًا */
	function renderGroupedTasks(container, tasks){
		container.innerHTML = '';
		var buckets = {};
		DAY_ORDER.forEach(function(d){ buckets[d] = []; });
		buckets[''] = [];
		tasks.forEach(function(t){
			var key = DAY_ORDER.indexOf(t.task_day) !== -1 ? t.task_day : '';
			buckets[key].push(t);
		});
		DAY_ORDER.concat(['']).forEach(function(key){
			var list = buckets[key];
			if(!list.length) return;
			var heading = document.createElement('div');
			heading.className = 'et-tasks-day-heading';
			heading.textContent = key ? list[0].day_label : 'مهام أخرى';
			container.appendChild(heading);
			var ul = document.createElement('ul');
			ul.className = 'et-tasks-list';
			list.forEach(function(t){ ul.appendChild(buildTaskItem(t)); });
			container.appendChild(ul);
		});
	}

	function loadWeeklyTasks(){
		tasksLoading.hidden = false;
		tasksEmpty.hidden = true;
		tasksWrap.hidden = true;
		apiFetch('/weekly-tasks?token=' + encodeURIComponent(state.token)).then(function(data){
			tasksLoaded = true;
			tasksLoading.hidden = true;
			var hasAny = (data.current && data.current.length) || (data.previous_pending && data.previous_pending.length);
			myTasksCache = [].concat(data.previous_pending || [], data.current || []);
			if(!hasAny){
				tasksEmpty.hidden = false;
				tasksCountBadge.hidden = true;
				myBoard.innerHTML = '';
				return;
			}
			tasksWrap.hidden = myViewMode !== 'list';
			myBoard.hidden = myViewMode !== 'board';
			tasksPrevList.innerHTML = '';
			tasksCurrentList.innerHTML = '';
			if(data.previous_pending && data.previous_pending.length){
				tasksPrevSection.hidden = false;
				data.previous_pending.forEach(function(t){ tasksPrevList.appendChild(buildTaskItem(t)); });
			} else {
				tasksPrevSection.hidden = true;
			}
			if(data.current && data.current.length){
				tasksCurrentSection.hidden = false;
				renderGroupedTasks(tasksCurrentList, data.current);
			} else {
				tasksCurrentSection.hidden = true;
			}
			if(myViewMode === 'board'){ renderMyBoard(myTasksCache); }
			updateTasksBadge();
		}).catch(function(){
			tasksLoading.hidden = true;
			tasksEmpty.hidden = false;
			tasksEmpty.textContent = 'تعذر تحميل المهام، حاول مجددًا.';
		});
	}

	function setMyViewMode(mode){
		myViewMode = mode;
		myViewToggleList.className = 'et-view-toggle-btn' + (mode === 'list' ? ' et-view-toggle-btn--active' : '');
		myViewToggleBoard.className = 'et-view-toggle-btn' + (mode === 'board' ? ' et-view-toggle-btn--active' : '');
		tasksWrap.hidden = mode !== 'list';
		myBoard.hidden = mode !== 'board';
		if(mode === 'board'){ renderMyBoard(myTasksCache); }
	}
	myViewToggleList.addEventListener('click', function(){ setMyViewMode('list'); });
	myViewToggleBoard.addEventListener('click', function(){ setMyViewMode('board'); });

	/** لوحة "مهامي" المبسّطة للموظف — بدون سحب وإفلات (غير مدعوم باللمس على الجوال)، بل أزرار نقل مباشرة:
	 *  🆕 جديدة (اضغط "ابدأ التنفيذ" لتنتقل لـ⚙️) ← ⚙️ قيد التنفيذ (اضغط "تم التنفيذ" لترسل للمراجعة) ← 🏷 مراجعة ← ✅ مكتملة.
	 *  نفس فكرة Kanban الإدارة تمامًا، لكن بتفاعل مبني للمس بدل السحب. */
	// عمد "مكتملة" غير موجود هنا: المهام المعتمدة نهائيًا (status = 'done') لا تصل أصلاً لهذه
	// اللوحة — تُستبعد من السيرفر بمجرد اعتماد الإدارة لها (راجع ET_WeeklyTasks::get_for_employee)
	// حتى تختفي فورًا من صفحة الموظف بدل أن تبقى عالقة بعمود لن يفرغ منه شيء أبدًا.
	var MY_BOARD_COLUMNS = [
		{ key: 'not_started', label: '🆕 جديدة' },
		{ key: 'in_progress', label: '⚙️ قيد التنفيذ' },
		{ key: 'stuck', label: '⚠️ متوقفة' },
		{ key: 'review', label: '🏷 بانتظار الاعتماد' }
	];

	/** ينفّذ فعليًا نقل مهمة الموظف من عمود لعمود — نفس الإجراءين المستخدمين بالأزرار، لكن يُستدعى إما من
	 *  زر أو من إفلات سحب حقيقي، حتى لا يتكرر المنطق. الانتقالات المسموحة فقط: جديدة←قيد التنفيذ، قيد التنفيذ/متوقفة←مراجعة. */
	function startMyTask(t, onDone){
		return apiFetch('/weekly-tasks/update', {
			method: 'POST', headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: state.token, task_id: t.id, progress_percent: 10, work_status: 'started', achievements: '', current_work: 'بدأ العمل على المهمة' })
		}).then(function(){ loadWeeklyTasks(); if(onDone) onDone(); }).catch(function(){ if(onDone) onDone(); });
	}
	function finishMyTask(t, onDone){
		return apiFetch('/weekly-tasks/update', {
			method: 'POST', headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: state.token, task_id: t.id, progress_percent: 100, work_status: 'done_part', achievements: 'تم إنجاز المهمة', current_work: '' })
		}).then(function(){ loadWeeklyTasks(); toast('أُرسلت المهمة لاعتماد الإدارة.'); if(onDone) onDone(); }).catch(function(){ if(onDone) onDone(); });
	}
	function handleMyBoardMove(t, fromKey, toKey){
		if(fromKey === toKey) return;
		if(fromKey === 'not_started' && toKey === 'in_progress'){ startMyTask(t); return; }
		if((fromKey === 'in_progress' || fromKey === 'stuck') && toKey === 'review'){ finishMyTask(t); return; }
		toast('لا يمكن نقل المهمة مباشرة لهذه الحالة — انتقل خطوة بخطوة (جديدة ← قيد التنفيذ ← مراجعة).');
	}

	/** سحب حقيقي بالفأرة أو باللمس معًا عبر Pointer Events (بعكس HTML5 Drag & Drop الأصلي غير المدعوم باللمس) —
	 *  هذا ما يجعل السحب يشتغل على جوال الموظف فعليًا، وليس بالماوس فقط كما في لوحة الإدارة. */
	function makeMyCardDraggable(card, t){
		card.style.touchAction = 'none';
		card.addEventListener('pointerdown', function(e){
			if(e.target.closest('button')) return; // لا نبدأ سحبًا لو الضغطة على أحد الأزرار
			var startX = e.clientX, startY = e.clientY, dragging = false;
			var fromKey = kanbanColumnFor(t);
			var hoveredSection = null;
			try { card.setPointerCapture(e.pointerId); } catch(err){}

			function onMove(ev){
				var dx = ev.clientX - startX, dy = ev.clientY - startY;
				if(!dragging && (Math.abs(dx) > 8 || Math.abs(dy) > 8)){
					dragging = true;
					card.classList.add('et-my-board-card--dragging');
				}
				if(dragging){
					card.style.transform = 'translate(' + dx + 'px,' + dy + 'px)';
					card.style.visibility = 'hidden';
					var elUnder = document.elementFromPoint(ev.clientX, ev.clientY);
					card.style.visibility = '';
					var section = elUnder ? elUnder.closest('.et-my-board-section') : null;
					if(section !== hoveredSection){
						if(hoveredSection) hoveredSection.classList.remove('et-my-board-section--dragover');
						hoveredSection = section;
						if(hoveredSection) hoveredSection.classList.add('et-my-board-section--dragover');
					}
				}
			}
			function onUp(ev){
				card.removeEventListener('pointermove', onMove);
				card.removeEventListener('pointerup', onUp);
				card.removeEventListener('pointercancel', onUp);
				try { card.releasePointerCapture(e.pointerId); } catch(err){}
				if(hoveredSection) hoveredSection.classList.remove('et-my-board-section--dragover');
				if(dragging){
					card.classList.remove('et-my-board-card--dragging');
					card.style.transform = '';
					if(hoveredSection){ handleMyBoardMove(t, fromKey, hoveredSection.dataset.colKey); }
				}
			}
			card.addEventListener('pointermove', onMove);
			card.addEventListener('pointerup', onUp);
			card.addEventListener('pointercancel', onUp);
		});
	}

	function renderMyBoard(tasks){
		myBoard.innerHTML = '';
		var grouped = {};
		MY_BOARD_COLUMNS.forEach(function(c){ grouped[c.key] = []; });
		// حماية إضافية: لو وصلت مهمة "مكتملة" فعلاً بالخطأ (بيانات مخزّنة قديمة بالمتصفح مثلاً)، لا يوجد
		// عمود 'done' هنا أصلاً بعد الآن — نتجاهلها بدل أن يتعطل السكربت بمحاولة الدفع لمصفوفة غير موجودة.
		tasks.forEach(function(t){ var colKey = kanbanColumnFor(t); if(grouped[colKey]) grouped[colKey].push(t); });

		MY_BOARD_COLUMNS.forEach(function(col){
			var section = document.createElement('div');
			section.className = 'et-my-board-section';
			section.dataset.colKey = col.key;
			var head = document.createElement('div');
			head.className = 'et-my-board-head';
			head.innerHTML = '<span>' + col.label + '</span><span class="et-kanban-col-count">' + grouped[col.key].length + '</span>';
			section.appendChild(head);

			if(!grouped[col.key].length){
				var hint = document.createElement('div');
				hint.className = 'et-kanban-empty-hint';
				hint.textContent = 'اسحب مهمة هنا';
				section.appendChild(hint);
			}

			grouped[col.key].forEach(function(t){
				var card = document.createElement('div');
				card.className = 'et-my-board-card';
				var titleEl = document.createElement('div');
				titleEl.className = 'et-kanban-card-title';
				titleEl.textContent = t.title;
				card.appendChild(titleEl);
				var metaEl = document.createElement('div');
				metaEl.className = 'et-kanban-card-meta';
				metaEl.innerHTML = '<span>' + t.day_label + '</span><span>' + t.progress_percent + '٪</span>';
				card.appendChild(metaEl);
				if(t.urgency){
					var urg = document.createElement('div');
					urg.className = 'et-urgency-badge et-urgency-badge--' + t.urgency.level;
					urg.style.marginTop = '5px';
					urg.textContent = '⏰ ' + t.urgency.label;
					card.appendChild(urg);
				}

				if(col.key === 'not_started'){
					var startBtn = document.createElement('button');
					startBtn.type = 'button';
					startBtn.className = 'et-my-board-action';
					startBtn.textContent = '▶️ خذ المهمة وابدأ التنفيذ';
					startBtn.addEventListener('click', function(){ startBtn.disabled = true; startMyTask(t); });
					card.appendChild(startBtn);
				} else if(col.key === 'in_progress' || col.key === 'stuck'){
					var finishBtn = document.createElement('button');
					finishBtn.type = 'button';
					finishBtn.className = 'et-my-board-action';
					finishBtn.textContent = '✅ تم التنفيذ';
					finishBtn.addEventListener('click', function(){ finishBtn.disabled = true; finishMyTask(t); });
					card.appendChild(finishBtn);
					var detailBtn = document.createElement('button');
					detailBtn.type = 'button';
					detailBtn.className = 'et-my-board-action et-my-board-action--ghost';
					detailBtn.textContent = '📝 تحديث تفصيلي';
					detailBtn.addEventListener('click', function(){ setMyViewMode('list'); });
					card.appendChild(detailBtn);
				} else if(col.key === 'review'){
					var reviewNote = document.createElement('div');
					reviewNote.className = 'et-review-badge';
					reviewNote.style.marginTop = '6px';
					reviewNote.textContent = '🏷 بانتظار اعتماد الإدارة النهائي';
					card.appendChild(reviewNote);
				}

				makeMyCardDraggable(card, t);
				section.appendChild(card);
			});
			myBoard.appendChild(section);
		});
	}

	function apiFetch(path, options){
		options = options || {};
		options.headers = options.headers || {};
		options.headers['X-WP-Nonce'] = NONCE;
		return fetch(REST + path, options).then(function(res){
			return res.json().then(function(json){
				if(!res.ok){ throw (json && json.message) ? json.message : 'حدث خطأ غير متوقع'; }
				return json;
			});
		});
	}

	function loadEmployees(){
		apiFetch('/employees').then(function(data){
			state.employees = data.employees || [];
		}).catch(function(err){
			pickerMsg.hidden = false;
			pickerMsg.className = 'et-inline-msg et-inline-msg--error';
			pickerMsg.textContent = typeof err === 'string' ? err : 'تعذر تحميل قائمة الموظفين، حاول تحديث الصفحة.';
		});
	}
	loadEmployees();

	searchInput.addEventListener('input', function(){
		var q = searchInput.value.trim();
		searchResults.innerHTML = '';
		if(!q){ return; }
		var matches = state.employees.filter(function(e){
			return e.name.indexOf(q) !== -1;
		}).slice(0, 8);
		matches.forEach(function(e){
			var li = document.createElement('li');
			li.innerHTML = '<span>' + e.name + '</span><span class="dept">' + (e.department||'') + '</span>';
			li.addEventListener('click', function(){ goToCodeStep(e.id, e.name); });
			searchResults.appendChild(li);
		});
	});

	/** بعد اختيار الاسم: ننتقل لخطوة إدخال رمز الدخول الثابت الخاص بالموظف قبل المتابعة */
	function goToCodeStep(id, name){
		pickerMsg.hidden = true;
		searchInput.value = name;
		searchResults.innerHTML = '';
		state.pendingId = id;
		state.pendingName = name;
		codeInput.value = '';
		codeMsg.hidden = true;
		codeGreeting.textContent = '🔐 مرحبًا ' + name;
		showView('code');
		setTimeout(function(){ codeInput.focus(); }, 50);
	}

	function submitCode(){
		var code = codeInput.value.trim();
		if(!code){
			codeMsg.hidden = false;
			codeMsg.textContent = 'الرجاء إدخال رمز الدخول.';
			return;
		}
		codeMsg.hidden = true;
		codeSubmit.disabled = true;
		apiFetch('/select', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ employee_id: state.pendingId, code: code })
		}).then(function(data){
			codeSubmit.disabled = false;
			state.token = data.token;
			state.employeeId = data.employee.id;
			state.employeeName = data.employee.name;
			document.getElementById('et-greeting').textContent = '👋 مرحبًا ' + data.employee.name;
			refreshNotifBadge();

			if(data.gamification && data.gamification.streak > 0){
				document.getElementById('et-streak-badge').hidden = false;
				document.getElementById('et-streak-count').textContent = data.gamification.streak;
			}

			if(data.already_submitted && !data.can_edit){
				alreadyMsg.hidden = false;
				alreadyMsg.textContent = 'لقد أرسلت تحديثك اليوم بالفعل ✅ يمكنك التواصل مع إدارتك المباشرة لأي تعديل إضافي.';
				form.hidden = true;
			} else {
				alreadyMsg.hidden = true;
				form.hidden = false;
				if(data.already_submitted && data.can_edit){
					alreadyMsg.hidden = false;
					alreadyMsg.textContent = 'لديك تحديث مُرسل اليوم، ولا يزال بإمكانك تعديله خلال المهلة المتاحة.';
				}
			}
			showView('form');
			showTab('update');
		}).catch(function(err){
			codeSubmit.disabled = false;
			codeMsg.hidden = false;
			codeMsg.textContent = typeof err === 'string' ? err : 'تعذر التحقق من الرمز، حاول مجددًا.';
		});
	}
	codeSubmit.addEventListener('click', submitCode);
	codeInput.addEventListener('keydown', function(ev){ if(ev.key === 'Enter'){ ev.preventDefault(); submitCode(); } });
	codeBack.addEventListener('click', function(){
		state.pendingId = null;
		searchInput.value = '';
		showView('picker');
	});

	document.getElementById('et-change-name').addEventListener('click', function(){
		state.token = null;
		tasksLoaded = false;
		form.reset();
		state.selectedFiles = [];
		renderFileList();
		document.getElementById('et-problem-fields').hidden = true;
		document.getElementById('et-assistance-field').hidden = true;
		document.getElementById('et-streak-badge').hidden = true;
		searchInput.value = '';
		showView('picker');
	});
	document.getElementById('et-success-back').addEventListener('click', function(){
		state.token = null;
		tasksLoaded = false;
		form.reset();
		state.selectedFiles = [];
		renderFileList();
		searchInput.value = '';
		showView('picker');
	});

	// ================= قسم "الإدارة" — دخول برمز سري مشترك تحدده الإدارة من الإعدادات =================
	var adminState = { token: null };

	var adminLoginBox = document.getElementById('et-admin-login-box');
	var adminPanel = document.getElementById('et-admin-panel');
	var adminCodeInput = document.getElementById('et-admin-code-input');
	var adminLoginMsg = document.getElementById('et-admin-login-msg');
	var adminLoginBtn = document.getElementById('et-admin-login-btn');
	var adminLogoutBtn = document.getElementById('et-admin-logout');

	var adminTabAttendance = document.getElementById('et-admin-tab-attendance');
	var adminPanelAttendance = document.getElementById('et-admin-panel-attendance');
	var adminTabDashboard = document.getElementById('et-admin-tab-dashboard');
	var adminTabView = document.getElementById('et-admin-tab-view');
	var adminTabAdd = document.getElementById('et-admin-tab-add');
	var adminTabSent = document.getElementById('et-admin-tab-sent');
	var adminTabPerformance = document.getElementById('et-admin-tab-performance');
	var adminTabProjects = document.getElementById('et-admin-tab-projects');
	var adminTabTeam = document.getElementById('et-admin-tab-team');
	var adminTabReport = document.getElementById('et-admin-tab-report');
	var adminTabAudit = document.getElementById('et-admin-tab-audit');
	var adminTabLeave = document.getElementById('et-admin-tab-leave');
	var adminTabSick = document.getElementById('et-admin-tab-sick');
	var adminTabPermission = document.getElementById('et-admin-tab-permission');
	var adminPanelLeave = document.getElementById('et-admin-panel-leave');
	var adminPanelSick = document.getElementById('et-admin-panel-sick');
	var adminPanelPermission = document.getElementById('et-admin-panel-permission');
	var adminPanelDashboard = document.getElementById('et-admin-panel-dashboard');
	var adminPanelView = document.getElementById('et-admin-panel-view');
	var adminPanelAdd = document.getElementById('et-admin-panel-add');
	var adminPanelSent = document.getElementById('et-admin-panel-sent');
	var adminPanelPerformance = document.getElementById('et-admin-panel-performance');
	var adminPanelProjects = document.getElementById('et-admin-panel-projects');
	var adminPanelTeam = document.getElementById('et-admin-panel-team');
	var adminPanelReport = document.getElementById('et-admin-panel-report');
	var adminPanelAudit = document.getElementById('et-admin-panel-audit');
	var teamLoading = document.getElementById('et-team-loading');
	var teamList = document.getElementById('et-team-list');
	var adminReportFilterEmployeeInput = document.getElementById('et-admin-report-filter-employee-input');
	var adminReportFilterEmployee = document.getElementById('et-admin-report-filter-employee');
	var adminReportFilterEmployeeResults = document.getElementById('et-admin-report-filter-employee-results');
	var adminReportDateFrom = document.getElementById('et-admin-report-date-from');
	var adminReportDateTo = document.getElementById('et-admin-report-date-to');
	var adminReportLoading = document.getElementById('et-admin-report-loading');
	var adminReportEmpty = document.getElementById('et-admin-report-empty');
	var adminReportList = document.getElementById('et-admin-report-list');
	var auditLoading = document.getElementById('et-audit-loading');
	var auditEmpty = document.getElementById('et-audit-empty');
	var auditList = document.getElementById('et-audit-list');

	var dashCounts = document.getElementById('et-dash-counts');
	var dashNowDoing = document.getElementById('et-dash-now-doing');
	var dashNowDoingEmpty = document.getElementById('et-dash-now-doing-empty');
	var dashProblems = document.getElementById('et-dash-problems');
	var dashProblemsEmpty = document.getElementById('et-dash-problems-empty');
	var dashProjects = document.getElementById('et-dash-projects');
	var dashProjectsEmpty = document.getElementById('et-dash-projects-empty');
	var dashTimeline = document.getElementById('et-dash-timeline');
	var dashTimelineEmpty = document.getElementById('et-dash-timeline-empty');
	var dashLoading = document.getElementById('et-dash-loading');

	var adminProjectsListView = document.getElementById('et-admin-projects-list-view');
	var adminProjectDetailView = document.getElementById('et-admin-project-detail-view');
	var adminProjectNewTitle = document.getElementById('et-project-new-title');
	var adminProjectNewSubmit = document.getElementById('et-project-new-submit');
	var adminProjectsLoading = document.getElementById('et-projects-loading');
	var adminProjectsEmpty = document.getElementById('et-projects-empty');
	var adminProjectsList = document.getElementById('et-projects-list');
	var adminProjectBackBtn = document.getElementById('et-project-back-btn');
	var adminProjectDetailTitle = document.getElementById('et-project-detail-title');
	var adminProjectDetailDesc = document.getElementById('et-project-detail-desc');
	var adminProjectChain = document.getElementById('et-project-chain');
	var adminProjectLinkTaskInput = document.getElementById('et-project-link-task-input');
	var adminProjectLinkTaskId = document.getElementById('et-project-link-task-id');
	var adminProjectLinkTaskResults = document.getElementById('et-project-link-task-results');
	var adminProjectLinkOrder = document.getElementById('et-project-link-order');
	var adminProjectLinkSubmit = document.getElementById('et-project-link-submit');
	var currentProjectId = null;
	var adminAllTasksCache = []; // كل مهام الأسبوع الحالي، تُستخدم للبحث عند ربط مهمة بمشروع

	var adminProjectTaskTitle = document.getElementById('et-project-task-title');
	var adminProjectTaskDay = document.getElementById('et-project-task-day');
	var adminProjectTaskPriority = document.getElementById('et-project-task-priority');
	var adminProjectTaskDue = document.getElementById('et-project-task-due');
	var adminProjectTaskMembers = document.getElementById('et-project-task-members');
	var adminProjectTaskAddMember = document.getElementById('et-project-task-add-member');
	var adminProjectTaskMsg = document.getElementById('et-project-task-msg');
	var adminProjectTaskSubmit = document.getElementById('et-project-task-submit');

	var adminPerfMonthInput = document.getElementById('et-admin-perf-month');
	var adminPerfLoading = document.getElementById('et-admin-perf-loading');
	var adminPerfEmpty = document.getElementById('et-admin-perf-empty');
	var adminPerfList = document.getElementById('et-admin-perf-list');

	var adminSentFilterEmployee = document.getElementById('et-admin-sent-filter-employee');
	var adminSentFilterEmployeeInput = document.getElementById('et-admin-sent-filter-employee-input');
	var adminSentFilterEmployeeResults = document.getElementById('et-admin-sent-filter-employee-results');
	var adminSentLoading = document.getElementById('et-admin-sent-loading');
	var adminSentEmpty = document.getElementById('et-admin-sent-empty');
	var adminSentList = document.getElementById('et-admin-sent-list');
	var adminSentLoaded = false;

	var adminFilterEmployee = document.getElementById('et-admin-filter-employee');
	var adminFilterEmployeeInput = document.getElementById('et-admin-filter-employee-input');
	var adminFilterEmployeeResults = document.getElementById('et-admin-filter-employee-results');
	var adminFilterWeek = document.getElementById('et-admin-filter-week');
	var adminTasksLoading = document.getElementById('et-admin-tasks-loading');
	var adminTasksEmpty = document.getElementById('et-admin-tasks-empty');
	var adminTasksList = document.getElementById('et-admin-tasks-list');
	var adminKanbanBoard = document.getElementById('et-admin-kanban-board');
	var viewToggleList = document.getElementById('et-view-toggle-list');
	var viewToggleKanban = document.getElementById('et-view-toggle-kanban');
	var adminViewMode = 'list';

	var adminAddEmployee = document.getElementById('et-admin-add-employee');
	var adminAddEmployeeInput = document.getElementById('et-admin-add-employee-input');
	var adminAddEmployeeResults = document.getElementById('et-admin-add-employee-results');
	var adminAddWeek = document.getElementById('et-admin-add-week');
	var adminAddRows = document.getElementById('et-admin-add-rows');
	var adminAddRowBtn = document.getElementById('et-admin-add-row-btn');
	var adminAddNotify = document.getElementById('et-admin-add-notify');
	var adminAddMsg = document.getElementById('et-admin-add-msg');
	var adminAddSubmit = document.getElementById('et-admin-add-submit');

	var ADMIN_DAY_OPTS = [['', 'غير محدد'], ['sunday', 'الأحد'], ['monday', 'الاثنين'], ['tuesday', 'الثلاثاء'], ['wednesday', 'الأربعاء'], ['thursday', 'الخميس']];
	var ADMIN_PRIORITY_OPTS = [['low', 'عادية'], ['medium', 'متوسطة'], ['high', 'عالية'], ['critical', 'عاجلة']];

	function todayISO(){
		var d = new Date();
		var m = ('0' + (d.getMonth() + 1)).slice(-2);
		var day = ('0' + d.getDate()).slice(-2);
		return d.getFullYear() + '-' + m + '-' + day;
	}

	/** بداية أسبوع العمل الحالي (الأحد) — لازم تطابق ET_WeeklyTasks::current_week_start() بالسيرفر
	 *  حتى تظهر المهام المضافة عند الموظف مباشرة (نفس منطق: طرح رقم يوم الأسبوع من تاريخ اليوم) */
	function currentWeekStartISO(){
		var d = new Date();
		d.setDate(d.getDate() - d.getDay());
		var m = ('0' + (d.getMonth() + 1)).slice(-2);
		var day = ('0' + d.getDate()).slice(-2);
		return d.getFullYear() + '-' + m + '-' + day;
	}

	document.getElementById('et-goto-admin').addEventListener('click', function(){
		showView('admin');
		var cached = sessionStorage.getItem('et_admin_token');
		if(cached){
			adminState.token = cached;
			enterAdminPanel();
		} else {
			adminLoginBox.hidden = false;
			adminPanel.hidden = true;
		}
	});

	document.getElementById('et-admin-back').addEventListener('click', function(){
		showView('picker');
	});

	adminLoginBtn.addEventListener('click', function(){
		var code = adminCodeInput.value.trim();
		if(!code) return;
		adminLoginMsg.hidden = true;
		adminLoginBtn.disabled = true;
		adminLoginBtn.textContent = 'جارِ التحقق…';
		apiFetch('/admin-login', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ code: code })
		}).then(function(data){
			adminState.token = data.token;
			sessionStorage.setItem('et_admin_token', data.token);
			adminCodeInput.value = '';
			enterAdminPanel();
		}).catch(function(err){
			adminLoginMsg.hidden = false;
			adminLoginMsg.textContent = typeof err === 'string' ? err : 'تعذر تسجيل الدخول، حاول مجددًا.';
		}).then(function(){
			adminLoginBtn.disabled = false;
			adminLoginBtn.textContent = 'دخول';
		});
	});
	adminCodeInput.addEventListener('keydown', function(e){ if(e.key === 'Enter'){ adminLoginBtn.click(); } });

	adminLogoutBtn.addEventListener('click', function(){
		adminState.token = null;
		sessionStorage.removeItem('et_admin_token');
		adminLoginBox.hidden = false;
		adminPanel.hidden = true;
	});

	function enterAdminPanel(){
		adminLoginMsg.hidden = true;
		adminLoginBox.hidden = true;
		adminPanel.hidden = false;
		if(!adminAddWeek.value) adminAddWeek.value = currentWeekStartISO();
		if(adminAddRows.children.length === 0){ addAdminTaskRow(); }
		populateAdminEmployeeSelects();
		showAdminTab('dashboard');
		refreshNotifBadge();
		headerSearch.hidden = false;
	}

	function showAdminTab(name){
		adminTabAttendance.className = 'et-tab' + (name === 'attendance' ? ' et-tab--active' : '');
		adminTabDashboard.className = 'et-tab' + (name === 'dashboard' ? ' et-tab--active' : '');
		adminTabView.className = 'et-tab' + (name === 'view' ? ' et-tab--active' : '');
		adminTabAdd.className = 'et-tab' + (name === 'add' ? ' et-tab--active' : '');
		adminTabSent.className = 'et-tab' + (name === 'sent' ? ' et-tab--active' : '');
		adminTabPerformance.className = 'et-tab' + (name === 'performance' ? ' et-tab--active' : '');
		adminTabProjects.className = 'et-tab' + (name === 'projects' ? ' et-tab--active' : '');
		adminTabTeam.className = 'et-tab' + (name === 'team' ? ' et-tab--active' : '');
		adminTabReport.className = 'et-tab' + (name === 'report' ? ' et-tab--active' : '');
		adminTabAudit.className = 'et-tab' + (name === 'audit' ? ' et-tab--active' : '');
		adminTabLeave.className = 'et-tab' + (name === 'leave' ? ' et-tab--active' : '');
		adminTabSick.className = 'et-tab' + (name === 'sick' ? ' et-tab--active' : '');
		adminTabPermission.className = 'et-tab' + (name === 'permission' ? ' et-tab--active' : '');
		adminPanelAttendance.hidden = name !== 'attendance';
		adminPanelDashboard.hidden = name !== 'dashboard';
		adminPanelView.hidden = name !== 'view';
		adminPanelAdd.hidden = name !== 'add';
		adminPanelSent.hidden = name !== 'sent';
		adminPanelPerformance.hidden = name !== 'performance';
		adminPanelProjects.hidden = name !== 'projects';
		adminPanelTeam.hidden = name !== 'team';
		adminPanelReport.hidden = name !== 'report';
		adminPanelAudit.hidden = name !== 'audit';
		adminPanelLeave.hidden = name !== 'leave';
		adminPanelSick.hidden = name !== 'sick';
		adminPanelPermission.hidden = name !== 'permission';
		headerSearch.value = ''; headerSearch.dispatchEvent(new Event('input'));
		if(name === 'dashboard'){ loadAdminDashboard(); }
		if(name === 'view'){ loadAdminTasks(); }
		if(name === 'sent'){ loadAdminSentUpdates(); }
		if(name === 'performance'){ loadAdminPerformance(); }
		if(name === 'projects'){ showProjectsListView(); loadAdminProjects(); }
		if(name === 'team'){ loadAdminTeam(); }
		if(name === 'report'){ loadAdminWeeklyReport(); }
		if(name === 'audit'){ loadAdminAudit(); }
		if(name === 'leave'){ loadAdminLeaveRequests(); loadAdminBalances(); }
		if(name === 'sick'){ loadAdminSickRequests(); }
		if(name === 'permission'){ loadAdminPermissionRequests(); }
		if(name === 'attendance'){ initAdminAttendancePanel(); }
	}
	adminTabAttendance.addEventListener('click', function(){ showAdminTab('attendance'); });
	adminTabDashboard.addEventListener('click', function(){ showAdminTab('dashboard'); });
	adminTabView.addEventListener('click', function(){ showAdminTab('view'); });
	adminTabAdd.addEventListener('click', function(){ showAdminTab('add'); });
	adminTabSent.addEventListener('click', function(){ showAdminTab('sent'); });
	adminTabPerformance.addEventListener('click', function(){ showAdminTab('performance'); });
	adminTabProjects.addEventListener('click', function(){ showAdminTab('projects'); });
	adminTabTeam.addEventListener('click', function(){ showAdminTab('team'); });
	adminTabReport.addEventListener('click', function(){ showAdminTab('report'); });
	adminTabLeave.addEventListener('click', function(){ showAdminTab('leave'); });
	adminTabSick.addEventListener('click', function(){ showAdminTab('sick'); });
	adminTabPermission.addEventListener('click', function(){ showAdminTab('permission'); });
	adminTabAudit.addEventListener('click', function(){ showAdminTab('audit'); });

	/* ================= نظام "الحضور والانصراف" — لوحة الإدارة ================= */

	var ATT_ICONS_ADMIN = { present:'🟢', late:'🟡', absent:'🔴', leave:'🔵', sick:'🟣', permission:'🟠', not_yet:'⚪', off:'⚪' };
	var attSubtabDay = document.getElementById('et-att-subtab-day');
	var attSubtabReports = document.getElementById('et-att-subtab-reports');
	var attSubtabAudit = document.getElementById('et-att-subtab-audit');
	var attSubtabSettings = document.getElementById('et-att-subtab-settings');
	var attDaySection = document.getElementById('et-att-day-section');
	var attReportsSection = document.getElementById('et-att-reports-section');
	var attAuditSection = document.getElementById('et-att-audit-section');
	var attSettingsSection = document.getElementById('et-att-settings-section');

	var attDayDate = document.getElementById('et-att-day-date');
	var attDayStatusFilter = document.getElementById('et-att-day-status-filter');
	var attDaySearch = document.getElementById('et-att-day-search');
	var attDayStats = document.getElementById('et-att-day-stats');
	var attDayLoading = document.getElementById('et-att-day-loading');
	var attDayEmpty = document.getElementById('et-att-day-empty');
	var attDayTableWrap = document.getElementById('et-att-day-table-wrap');
	var attDayTbody = document.getElementById('et-att-day-tbody');
	var attDayCache = [];

	var attReportEmployeeInput = document.getElementById('et-att-report-employee-input');
	var attReportEmployeeId = document.getElementById('et-att-report-employee-id');
	var attReportEmployeeResults = document.getElementById('et-att-report-employee-results');
	var attReportFrom = document.getElementById('et-att-report-from');
	var attReportTo = document.getElementById('et-att-report-to');
	var attReportExportBtn = document.getElementById('et-att-report-export-btn');
	var attReportLoading = document.getElementById('et-att-report-loading');
	var attReportEmpty = document.getElementById('et-att-report-empty');
	var attReportTableWrap = document.getElementById('et-att-report-table-wrap');
	var attReportTbody = document.getElementById('et-att-report-tbody');

	var attAuditEmployeeInput = document.getElementById('et-att-audit-employee-input');
	var attAuditEmployeeId = document.getElementById('et-att-audit-employee-id');
	var attAuditEmployeeResults = document.getElementById('et-att-audit-employee-results');
	var attAuditLoading = document.getElementById('et-att-audit-loading');
	var attAuditEmpty = document.getElementById('et-att-audit-empty');
	var attAuditList = document.getElementById('et-att-audit-list');

	var attSetMorningStart = document.getElementById('et-att-set-morning-start');
	var attSetMorningEnd = document.getElementById('et-att-set-morning-end');
	var attSetEveningStart = document.getElementById('et-att-set-evening-start');
	var attSetEveningEnd = document.getElementById('et-att-set-evening-end');
	var attSetGrace = document.getElementById('et-att-set-grace');
	var attSetHours = document.getElementById('et-att-set-hours');
	var attSetDays = document.getElementById('et-att-set-days');
	var attSetLat = document.getElementById('et-att-set-lat');
	var attSetLng = document.getElementById('et-att-set-lng');
	var attSetRadius = document.getElementById('et-att-set-radius');
	var attSetMsg = document.getElementById('et-att-set-msg');
	var attSetSave = document.getElementById('et-att-set-save');
	var ATT_DAY_OPTS = [['sunday','الأحد'],['monday','الاثنين'],['tuesday','الثلاثاء'],['wednesday','الأربعاء'],['thursday','الخميس'],['friday','الجمعة'],['saturday','السبت']];

	var attModal = document.getElementById('et-att-edit-modal');
	var attModalClose = document.getElementById('et-att-modal-close');
	var attModalEmployee = document.getElementById('et-att-modal-employee');
	var attModalDate = document.getElementById('et-att-modal-date');
	var attModalCurrent = document.getElementById('et-att-modal-current');
	var attModalStatus = document.getElementById('et-att-modal-status');
	var attModalCheckin = document.getElementById('et-att-modal-checkin');
	var attModalCheckout = document.getElementById('et-att-modal-checkout');
	var attModalReason = document.getElementById('et-att-modal-reason');
	var attModalNotes = document.getElementById('et-att-modal-notes');
	var attModalMsg = document.getElementById('et-att-modal-msg');
	var attModalSave = document.getElementById('et-att-modal-save');
	var attModalCurrentRow = null;

	var attInitDone = false;

	function initAdminAttendancePanel(){
		if(!attDayDate.value) attDayDate.value = todayISO();
		if(!attReportFrom.value){
			var d = new Date(); d.setDate(d.getDate() - 29);
			attReportFrom.value = d.toISOString().slice(0,10);
		}
		if(!attReportTo.value) attReportTo.value = todayISO();
		if(!attInitDone){
			attInitDone = true;
			setupEmployeeAutocomplete(attReportEmployeeInput, attReportEmployeeId, attReportEmployeeResults, loadAdminAttendanceReport);
			setupEmployeeAutocomplete(attAuditEmployeeInput, attAuditEmployeeId, attAuditEmployeeResults, loadAdminAttendanceAudit);
			ATT_DAY_OPTS.forEach(function(opt){
				var label = document.createElement('label');
				label.className = 'et-radio';
				label.innerHTML = '<input type="checkbox" value="' + opt[0] + '"> ' + opt[1];
				attSetDays.appendChild(label);
			});
		}
		showAttSubtab('day');
	}

	function showAttSubtab(name){
		attSubtabDay.className = 'et-view-toggle-btn' + (name === 'day' ? ' et-view-toggle-btn--active' : '');
		attSubtabReports.className = 'et-view-toggle-btn' + (name === 'reports' ? ' et-view-toggle-btn--active' : '');
		attSubtabAudit.className = 'et-view-toggle-btn' + (name === 'audit' ? ' et-view-toggle-btn--active' : '');
		attSubtabSettings.className = 'et-view-toggle-btn' + (name === 'settings' ? ' et-view-toggle-btn--active' : '');
		attDaySection.hidden = name !== 'day';
		attReportsSection.hidden = name !== 'reports';
		attAuditSection.hidden = name !== 'audit';
		attSettingsSection.hidden = name !== 'settings';
		if(name === 'day') loadAdminAttendanceDay();
		if(name === 'reports') loadAdminAttendanceReport();
		if(name === 'audit') loadAdminAttendanceAudit();
		if(name === 'settings') loadAdminAttendanceSettings();
	}
	attSubtabDay.addEventListener('click', function(){ showAttSubtab('day'); });
	attSubtabReports.addEventListener('click', function(){ showAttSubtab('reports'); });
	attSubtabAudit.addEventListener('click', function(){ showAttSubtab('audit'); });
	attSubtabSettings.addEventListener('click', function(){ showAttSubtab('settings'); });

	function attDashCard(num, label, color){
		var card = document.createElement('div');
		card.className = 'et-dash-count-card' + (color ? (' et-dash-count-card--' + color) : '');
		var n = document.createElement('div'); n.className = 'et-dash-count-num'; n.textContent = num;
		var l = document.createElement('div'); l.className = 'et-dash-count-label'; l.textContent = label;
		card.appendChild(n); card.appendChild(l);
		return card;
	}

	function loadAdminAttendanceDay(){
		attDayLoading.hidden = false; attDayEmpty.hidden = true; attDayTableWrap.hidden = true;
		apiFetch('/admin/attendance/day?token=' + encodeURIComponent(adminState.token) + '&date=' + encodeURIComponent(attDayDate.value || todayISO())).then(function(data){
			attDayLoading.hidden = true;
			attDayCache = data.items || [];
			attDayStats.innerHTML = '';
			var st = data.stats || {};
			attDayStats.appendChild(attDashCard(st.present||0, '🟢 حاضر', 'green'));
			attDayStats.appendChild(attDashCard(st.late||0, '🟡 متأخر', 'orange'));
			attDayStats.appendChild(attDashCard(st.absent||0, '🔴 غائب', 'red'));
			attDayStats.appendChild(attDashCard(st.leave||0, '🔵 إجازة', 'blue'));
			attDayStats.appendChild(attDashCard(st.sick||0, '🟣 مرضية', undefined));
			attDayStats.appendChild(attDashCard(st.permission||0, '🟠 استئذان', 'orange'));
			attDayStats.appendChild(attDashCard(st.not_yet||0, '⚪ لم يسجل', undefined));
			renderAdminAttendanceDayTable();
		}).catch(function(){
			attDayLoading.hidden = true; attDayEmpty.hidden = false;
		});
	}

	function renderAdminAttendanceDayTable(){
		var q = attDaySearch.value.trim().toLowerCase();
		var statusFilter = attDayStatusFilter.value;
		var rows = attDayCache.filter(function(r){
			if(statusFilter && r.status !== statusFilter) return false;
			if(q && (r.employee_name||'').toLowerCase().indexOf(q) === -1 && (r.department_name||'').toLowerCase().indexOf(q) === -1) return false;
			return true;
		});
		attDayTbody.innerHTML = '';
		attDayTableWrap.hidden = rows.length === 0;
		attDayEmpty.hidden = rows.length !== 0 || attDayCache.length !== 0;
		rows.forEach(function(r){
			var tr = document.createElement('tr');
			function td(text){ var el = document.createElement('td'); el.textContent = text; tr.appendChild(el); return el; }
			td(r.employee_name);
			td(r.department_name || '—');
			var statusTd = document.createElement('td');
			var badge = document.createElement('span');
			badge.className = 'et-att-badge et-att-badge--' + (r.status_color || 'gray');
			badge.textContent = (ATT_ICONS_ADMIN[r.status] || '⚪') + ' ' + r.status_label;
			statusTd.appendChild(badge);
			if(r.is_manual){ var m = document.createElement('span'); m.className = 'et-sub'; m.style.marginRight = '6px'; m.textContent = '✏️'; m.title = 'مُعدَّل يدويًا'; statusTd.appendChild(m); }
			tr.appendChild(statusTd);
			td(r.check_in ? fmtTime(r.check_in) : '—');
			td(r.check_out ? fmtTime(r.check_out) : '—');
			td(r.late_minutes > 0 ? (r.late_minutes + ' دقيقة') : '—');
			td(r.worked_label || '—');
			var actionTd = document.createElement('td');
			actionTd.style.cssText = 'display:flex;gap:6px;flex-wrap:wrap;';
			var btn = document.createElement('button');
			btn.type = 'button'; btn.className = 'et-att-edit-btn'; btn.textContent = '✏️ تعديل الحضور';
			btn.addEventListener('click', function(){ openAttEditModal(r); });
			var histBtn = document.createElement('button');
			histBtn.type = 'button'; histBtn.className = 'et-att-edit-btn'; histBtn.textContent = '📄 السجل';
			histBtn.addEventListener('click', function(){ openAttHistoryModal(r.employee_id, r.employee_name); });
			actionTd.appendChild(btn);
			actionTd.appendChild(histBtn);
			tr.appendChild(actionTd);
			attDayTbody.appendChild(tr);
		});
	}
	attDayDate.addEventListener('change', loadAdminAttendanceDay);
	attDayStatusFilter.addEventListener('change', renderAdminAttendanceDayTable);
	attDaySearch.addEventListener('input', renderAdminAttendanceDayTable);

	function openAttEditModal(r){
		attModalCurrentRow = r;
		attModalEmployee.textContent = r.employee_name;
		attModalDate.textContent = r.date;
		attModalCurrent.textContent = 'الحالة الحالية: ' + (ATT_ICONS_ADMIN[r.status] || '⚪') + ' ' + r.status_label;
		attModalStatus.value = (r.status === 'present' || r.status === 'late') ? r.status : 'absent';
		attModalCheckin.value = r.check_in ? r.check_in.substr(11,5) : '';
		attModalCheckout.value = r.check_out ? r.check_out.substr(11,5) : '';
		attModalReason.value = '';
		attModalNotes.value = '';
		attModalMsg.hidden = true;
		attModal.hidden = false;
	}
	attModalClose.addEventListener('click', function(){ attModal.hidden = true; });
	attModal.addEventListener('click', function(e){ if(e.target === attModal) attModal.hidden = true; });

	attModalSave.addEventListener('click', function(){
		if(!attModalCurrentRow) return;
		if(!attModalReason.value.trim()){
			attModalMsg.hidden = false; attModalMsg.className = 'et-inline-msg et-inline-msg--error';
			attModalMsg.textContent = 'سبب التعديل إجباري.';
			return;
		}
		attModalSave.disabled = true;
		apiFetch('/admin/attendance/manual-edit', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				token: adminState.token,
				employee_id: attModalCurrentRow.employee_id,
				date: attModalCurrentRow.date,
				status: attModalStatus.value,
				check_in: attModalCheckin.value,
				check_out: attModalCheckout.value,
				reason: attModalReason.value,
				notes: attModalNotes.value
			})
		}).then(function(){
			attModal.hidden = true;
			loadAdminAttendanceDay();
		}).catch(function(err){
			attModalMsg.hidden = false; attModalMsg.className = 'et-inline-msg et-inline-msg--error';
			attModalMsg.textContent = typeof err === 'string' ? err : 'تعذّر حفظ التعديل.';
		}).then(function(){ attModalSave.disabled = false; });
	});

	var attHistoryModal = document.getElementById('et-att-history-modal');
	var attHistoryModalClose = document.getElementById('et-att-history-modal-close');
	var attHistoryModalTitle = document.getElementById('et-att-history-modal-title');
	var attHistoryModalLoading = document.getElementById('et-att-history-modal-loading');
	var attHistoryModalEmpty = document.getElementById('et-att-history-modal-empty');
	var attHistoryModalList = document.getElementById('et-att-history-modal-list');
	attHistoryModalClose.addEventListener('click', function(){ attHistoryModal.hidden = true; });
	attHistoryModal.addEventListener('click', function(e){ if(e.target === attHistoryModal) attHistoryModal.hidden = true; });

	function openAttHistoryModal(employeeId, employeeName){
		attHistoryModalTitle.textContent = '📄 سجل حضور: ' + employeeName;
		attHistoryModal.hidden = false;
		attHistoryModalLoading.hidden = false; attHistoryModalEmpty.hidden = true; attHistoryModalList.innerHTML = '';
		apiFetch('/admin/attendance/employee-history?token=' + encodeURIComponent(adminState.token) + '&employee_id=' + encodeURIComponent(employeeId)).then(function(data){
			attHistoryModalLoading.hidden = true;
			var items = data.items || [];
			if(!items.length){ attHistoryModalEmpty.hidden = false; return; }
			items.forEach(function(s){
				var row = document.createElement('div');
				row.className = 'et-task-item';
				row.style.flexDirection = 'column'; row.style.alignItems = 'stretch';
				var top = document.createElement('div');
				top.style.cssText = 'display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;';
				var badge = document.createElement('span');
				badge.className = 'et-att-badge et-att-badge--' + (s.status_color || 'gray');
				badge.textContent = (ATT_ICONS_ADMIN[s.status] || '⚪') + ' ' + s.status_label;
				var dateEl = document.createElement('b'); dateEl.textContent = s.date;
				top.appendChild(dateEl); top.appendChild(badge);
				row.appendChild(top);
				if(s.check_in || s.check_out){
					var times = document.createElement('div');
					times.className = 'et-sub'; times.style.marginTop = '4px';
					times.textContent = 'الحضور: ' + (s.check_in ? fmtTime(s.check_in) : '—') + '   |   الانصراف: ' + (s.check_out ? fmtTime(s.check_out) : '—') + (s.worked_label ? ('   |   ساعات العمل: ' + s.worked_label) : '') + (s.is_manual ? '   |   ✏️ مُعدَّل يدويًا' : '');
					row.appendChild(times);
				}
				attHistoryModalList.appendChild(row);
			});
		}).catch(function(){
			attHistoryModalLoading.hidden = true; attHistoryModalEmpty.hidden = false;
		});
	}

	function loadAdminAttendanceReport(){
		attReportLoading.hidden = false; attReportEmpty.hidden = true; attReportTableWrap.hidden = true;
		var qs = '?token=' + encodeURIComponent(adminState.token) + '&date_from=' + encodeURIComponent(attReportFrom.value) + '&date_to=' + encodeURIComponent(attReportTo.value);
		if(attReportEmployeeId.value) qs += '&employee_id=' + encodeURIComponent(attReportEmployeeId.value);
		apiFetch('/admin/attendance/report' + qs).then(function(data){
			attReportLoading.hidden = true;
			var items = data.items || [];
			attReportEmpty.hidden = items.length > 0;
			attReportTableWrap.hidden = items.length === 0;
			attReportTbody.innerHTML = '';
			items.forEach(function(row){
				var tr = document.createElement('tr');
				function td(text){ var el = document.createElement('td'); el.textContent = text; tr.appendChild(el); }
				td(row.employee_name); td(row.department_name || '—');
				td(row.present); td(row.late); td(row.absent); td(row.leave); td(row.sick); td(row.permission);
				td(row.late_minutes);
				td(row.worked_minutes ? (Math.floor(row.worked_minutes/60) + 'س ' + (row.worked_minutes%60) + 'د') : '—');
				attReportTbody.appendChild(tr);
			});
		}).catch(function(){
			attReportLoading.hidden = true; attReportEmpty.hidden = false;
		});
	}
	attReportFrom.addEventListener('change', loadAdminAttendanceReport);
	attReportTo.addEventListener('change', loadAdminAttendanceReport);
	attReportExportBtn.addEventListener('click', function(){
		var qs = '?token=' + encodeURIComponent(adminState.token) + '&date_from=' + encodeURIComponent(attReportFrom.value) + '&date_to=' + encodeURIComponent(attReportTo.value);
		if(attReportEmployeeId.value) qs += '&employee_id=' + encodeURIComponent(attReportEmployeeId.value);
		window.open(REST + '/admin/attendance/report/export' + qs, '_blank');
	});

	function loadAdminAttendanceAudit(){
		attAuditLoading.hidden = false; attAuditEmpty.hidden = true; attAuditList.innerHTML = '';
		var qs = '?token=' + encodeURIComponent(adminState.token);
		if(attAuditEmployeeId.value) qs += '&employee_id=' + encodeURIComponent(attAuditEmployeeId.value);
		apiFetch('/admin/attendance/audit-logs' + qs).then(function(data){
			attAuditLoading.hidden = true;
			var items = data.items || [];
			if(!items.length){ attAuditEmpty.hidden = false; return; }
			items.forEach(function(a){
				var row = document.createElement('div');
				row.className = 'et-att-audit-row';
				row.innerHTML =
					'<div><b>' + a.employee_name + '</b> — ' + a.attendance_date + '</div>' +
					'<div>' + (ATT_ICONS_ADMIN[a.old_status]||'') + ' ' + (a.old_status||'—') + ' ← ' + (ATT_ICONS_ADMIN[a.new_status]||'') + ' ' + (a.new_status||'—') + '</div>' +
					'<div>السبب: ' + a.reason + '</div>' +
					(a.notes ? ('<div>ملاحظات: ' + a.notes + '</div>') : '') +
					'<div class="et-sub">بواسطة ' + a.admin_label + ' — ' + a.created_at + '</div>';
				attAuditList.appendChild(row);
			});
		}).catch(function(){
			attAuditLoading.hidden = true; attAuditEmpty.hidden = false;
		});
	}

	function loadAdminAttendanceSettings(){
		apiFetch('/admin/attendance/settings?token=' + encodeURIComponent(adminState.token)).then(function(s){
			attSetMorningStart.value = s.morning_start; attSetMorningEnd.value = s.morning_end;
			attSetEveningStart.value = s.evening_start; attSetEveningEnd.value = s.evening_end;
			attSetGrace.value = s.grace_minutes; attSetHours.value = s.work_hours;
			attSetLat.value = s.location_lat !== null ? s.location_lat : '';
			attSetLng.value = s.location_lng !== null ? s.location_lng : '';
			attSetRadius.value = s.radius_meters;
			Array.prototype.forEach.call(attSetDays.querySelectorAll('input[type=checkbox]'), function(cb){
				cb.checked = s.working_days.indexOf(cb.value) !== -1;
			});
		});
	}
	attSetSave.addEventListener('click', function(){
		var days = Array.prototype.filter.call(attSetDays.querySelectorAll('input[type=checkbox]'), function(cb){ return cb.checked; }).map(function(cb){ return cb.value; });
		attSetSave.disabled = true;
		apiFetch('/admin/attendance/settings/update', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				token: adminState.token,
				morning_start: attSetMorningStart.value, morning_end: attSetMorningEnd.value,
				evening_start: attSetEveningStart.value, evening_end: attSetEveningEnd.value,
				grace_minutes: attSetGrace.value, work_hours: attSetHours.value,
				location_lat: attSetLat.value, location_lng: attSetLng.value,
				radius_meters: attSetRadius.value, working_days: days
			})
		}).then(function(){
			attSetMsg.hidden = false; attSetMsg.className = 'et-inline-msg et-inline-msg--success';
			attSetMsg.textContent = '✅ تم حفظ إعدادات الدوام بنجاح.';
		}).catch(function(err){
			attSetMsg.hidden = false; attSetMsg.className = 'et-inline-msg et-inline-msg--error';
			attSetMsg.textContent = typeof err === 'string' ? err : 'تعذّر حفظ الإعدادات.';
		}).then(function(){ attSetSave.disabled = false; });
	});

	/* ================= نظام "الإجازات والاستئذانات" — لوحة الإدارة ================= */

	function adminLeaveStatusColor(status){
		if(status === 'approved') return 'green';
		if(status === 'rejected') return 'red';
		if(status === 'cancelled') return 'gray';
		return 'orange';
	}

	/** حساب أيام العمل الفعلية على المتصفح فورًا (معاينة فقط) — نفس منطق ET_LeaveCalc::working_days
	 *  بالسيرفر، الذي يبقى المصدر الرسمي والنهائي للحساب عند الإرسال الفعلي. */
	function calcWorkingDaysClient(startStr, endStr){
		if(!startStr || !endStr) return null;
		var start = new Date(startStr + 'T00:00:00');
		var end = new Date(endStr + 'T00:00:00');
		if(isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return null;
		var count = 0;
		var cur = new Date(start.getTime());
		var guard = 0;
		while(cur <= end && guard < 3660){
			var dow = cur.getDay(); // الأحد=0 ... السبت=6
			if(dow !== 5 && dow !== 6) count++;
			cur.setDate(cur.getDate() + 1);
			guard++;
		}
		return count;
	}

	function buildAdminDecideButtons(onApprove, onReject){
		var wrap = document.createElement('div');
		wrap.style.cssText = 'display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;';
		var approveBtn = document.createElement('button');
		approveBtn.type = 'button'; approveBtn.className = 'et-submit-btn'; approveBtn.style.cssText = 'padding:7px 14px;font-size:12.5px;width:auto;';
		approveBtn.textContent = '✅ موافقة';
		approveBtn.addEventListener('click', function(){
			if(!confirm('تأكيد الموافقة على هذا الطلب؟')) return;
			onApprove();
		});
		var rejectBtn = document.createElement('button');
		rejectBtn.type = 'button'; rejectBtn.className = 'et-task-update-toggle';
		rejectBtn.textContent = '❌ رفض';
		rejectBtn.addEventListener('click', function(){
			var reason = prompt('سبب الرفض (اختياري):', '');
			if(reason === null) return;
			if(!confirm('تأكيد رفض هذا الطلب؟')) return;
			onReject(reason);
		});
		wrap.appendChild(approveBtn); wrap.appendChild(rejectBtn);
		return wrap;
	}

	// ---- تبويب "الإجازات السنوية": طلبات / أرصدة / إضافة سابقة ----
	var adminLeaveSubtabRequests = document.getElementById('et-admin-leave-subtab-requests');
	var adminLeaveSubtabBalances = document.getElementById('et-admin-leave-subtab-balances');
	var adminLeaveSubtabAddpast = document.getElementById('et-admin-leave-subtab-addpast');
	var adminLeaveRequestsSection = document.getElementById('et-admin-leave-requests-section');
	var adminLeaveBalancesSection = document.getElementById('et-admin-leave-balances-section');
	var adminLeaveAddpastSection = document.getElementById('et-admin-leave-addpast-section');

	function showAdminLeaveSubtab(name){
		adminLeaveSubtabRequests.className = 'et-view-toggle-btn' + (name === 'requests' ? ' et-view-toggle-btn--active' : '');
		adminLeaveSubtabBalances.className = 'et-view-toggle-btn' + (name === 'balances' ? ' et-view-toggle-btn--active' : '');
		adminLeaveSubtabAddpast.className = 'et-view-toggle-btn' + (name === 'addpast' ? ' et-view-toggle-btn--active' : '');
		adminLeaveRequestsSection.hidden = name !== 'requests';
		adminLeaveBalancesSection.hidden = name !== 'balances';
		adminLeaveAddpastSection.hidden = name !== 'addpast';
		if(name === 'balances'){ loadAdminBalances(); }
	}
	adminLeaveSubtabRequests.addEventListener('click', function(){ showAdminLeaveSubtab('requests'); });
	adminLeaveSubtabBalances.addEventListener('click', function(){ showAdminLeaveSubtab('balances'); });
	adminLeaveSubtabAddpast.addEventListener('click', function(){ showAdminLeaveSubtab('addpast'); });

	var adminLeaveFilterEmployeeInput = document.getElementById('et-admin-leave-filter-employee-input');
	var adminLeaveFilterEmployee = document.getElementById('et-admin-leave-filter-employee');
	var adminLeaveFilterEmployeeResults = document.getElementById('et-admin-leave-filter-employee-results');
	var adminLeaveFilterStatus = document.getElementById('et-admin-leave-filter-status');
	var adminLeaveLoading = document.getElementById('et-admin-leave-loading');
	var adminLeaveEmpty = document.getElementById('et-admin-leave-empty');
	var adminLeaveListEl = document.getElementById('et-admin-leave-list');

	function loadAdminLeaveRequests(){
		adminLeaveLoading.hidden = false; adminLeaveEmpty.hidden = true; adminLeaveListEl.innerHTML = '';
		var qs = 'token=' + encodeURIComponent(adminState.token);
		if(adminLeaveFilterEmployee.value) qs += '&employee_id=' + encodeURIComponent(adminLeaveFilterEmployee.value);
		if(adminLeaveFilterStatus.value) qs += '&status=' + encodeURIComponent(adminLeaveFilterStatus.value);
		apiFetch('/admin/leave/requests?' + qs).then(function(data){
			adminLeaveLoading.hidden = true;
			var items = data.requests || [];
			if(!items.length){ adminLeaveEmpty.hidden = false; return; }
			items.forEach(function(r){ adminLeaveListEl.appendChild(buildAdminLeaveCard(r)); });
		}).catch(function(){
			adminLeaveLoading.hidden = true; adminLeaveEmpty.hidden = false;
			adminLeaveEmpty.textContent = 'تعذر تحميل الطلبات.';
		});
	}

	function buildAdminLeaveCard(r){
		var box = document.createElement('div');
		box.className = 'et-admin-task';
		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = r.employee_name + ' — من ' + r.start_date + ' إلى ' + r.end_date + ' (' + r.days_count + ' يوم)';
		box.appendChild(title);
		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var badge = document.createElement('span');
		badge.className = perfBadgeClass(adminLeaveStatusColor(r.status));
		badge.textContent = r.status_label;
		meta.appendChild(badge);
		var beforeSpan = document.createElement('span'); beforeSpan.textContent = '🕒 الرصيد قبل الطلب: ' + r.balance_before + ' يوم';
		meta.appendChild(beforeSpan);
		if(r.added_by_admin){ var adm = document.createElement('span'); adm.textContent = '📌 مسجلة من الإدارة'; meta.appendChild(adm); }
		box.appendChild(meta);
		if(r.notes){ var n = document.createElement('div'); n.className = 'et-task-desc'; n.textContent = '📝 ' + r.notes; box.appendChild(n); }
		if(r.status === 'rejected' && r.rejection_reason){ var rr = document.createElement('div'); rr.className = 'et-task-desc'; rr.textContent = '❌ سبب الرفض: ' + r.rejection_reason; box.appendChild(rr); }
		if(r.status === 'pending'){
			box.appendChild(buildAdminDecideButtons(function(){
				apiFetch('/admin/leave/requests/decide', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, id: r.id, status: 'approved' })
				}).then(function(){ toast('تمت الموافقة على الطلب.'); loadAdminLeaveRequests(); }).catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر تنفيذ العملية.'); });
			}, function(reason){
				apiFetch('/admin/leave/requests/decide', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, id: r.id, status: 'rejected', rejection_reason: reason })
				}).then(function(){ toast('تم رفض الطلب.'); loadAdminLeaveRequests(); }).catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر تنفيذ العملية.'); });
			}));
		}
		return box;
	}

	// ---- أرصدة الموظفين ----
	var adminBalancesLoading = document.getElementById('et-admin-balances-loading');
	var adminBalancesList = document.getElementById('et-admin-balances-list');

	function loadAdminBalances(){
		adminBalancesLoading.hidden = false; adminBalancesList.innerHTML = '';
		apiFetch('/admin/leave/balances?token=' + encodeURIComponent(adminState.token)).then(function(data){
			adminBalancesLoading.hidden = true;
			(data.balances || []).forEach(function(b){ adminBalancesList.appendChild(buildAdminBalanceCard(b)); });
		}).catch(function(){
			adminBalancesLoading.hidden = false;
			adminBalancesLoading.textContent = 'تعذر تحميل الأرصدة.';
		});
	}

	function buildAdminBalanceCard(b){
		var box = document.createElement('div');
		box.className = 'et-admin-task';
		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = b.employee_name + (b.department_name ? ' — ' + b.department_name : '');
		box.appendChild(title);
		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		[ 'المتبقي: ' + b.remaining_days, 'المستخدم: ' + b.used_days, 'المستحق: ' + b.total_entitled, 'تاريخ الاستحقاق: ' + b.accrual_start_date ].forEach(function(t){
			var s = document.createElement('span'); s.textContent = t; meta.appendChild(s);
		});
		box.appendChild(meta);
		var editBtn = document.createElement('button');
		editBtn.type = 'button'; editBtn.className = 'et-task-update-toggle';
		editBtn.textContent = '✏️ تعديل تاريخ الاستحقاق / رصيد إضافي';
		editBtn.addEventListener('click', function(){
			var newDate = prompt('تاريخ بداية استحقاق الإجازة (YYYY-MM-DD):', b.accrual_start_date);
			if(newDate === null) return;
			var newAdj = prompt('رصيد يدوي إضافي (أيام، موجب أو سالب):', b.manual_adjustment);
			if(newAdj === null) return;
			apiFetch('/admin/leave/balances/adjust', {
				method: 'POST', headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: adminState.token, employee_id: b.employee_id, accrual_start_date: newDate, manual_adjustment_days: newAdj })
			}).then(function(){ toast('تم تحديث رصيد الموظف.'); loadAdminBalances(); }).catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر تنفيذ العملية.'); });
		});
		box.appendChild(editBtn);
		return box;
	}

	// ---- إضافة إجازة سابقة ----
	var adminAddpastEmployeeInput = document.getElementById('et-admin-addpast-employee-input');
	var adminAddpastEmployeeId = document.getElementById('et-admin-addpast-employee-id');
	var adminAddpastEmployeeResults = document.getElementById('et-admin-addpast-employee-results');
	var adminAddpastStart = document.getElementById('et-admin-addpast-start');
	var adminAddpastEnd = document.getElementById('et-admin-addpast-end');
	var adminAddpastDaysPreview = document.getElementById('et-admin-addpast-days-preview');
	var adminAddpastNotes = document.getElementById('et-admin-addpast-notes');
	var adminAddpastMsg = document.getElementById('et-admin-addpast-msg');
	var adminAddpastSubmit = document.getElementById('et-admin-addpast-submit');

	function refreshAddpastPreview(){
		var d = calcWorkingDaysClient(adminAddpastStart.value, adminAddpastEnd.value);
		adminAddpastDaysPreview.textContent = d !== null ? ('📆 عدد الأيام (باستثناء الجمعة والسبت): ' + d + ' يوم') : '';
	}
	adminAddpastStart.addEventListener('change', refreshAddpastPreview);
	adminAddpastEnd.addEventListener('change', refreshAddpastPreview);

	adminAddpastSubmit.addEventListener('click', function(){
		adminAddpastMsg.hidden = true;
		if(!adminAddpastEmployeeId.value || !adminAddpastStart.value || !adminAddpastEnd.value){
			adminAddpastMsg.hidden = false; adminAddpastMsg.className = 'et-inline-msg et-inline-msg--error';
			adminAddpastMsg.textContent = 'الرجاء اختيار الموظف وتحديد التواريخ.';
			return;
		}
		adminAddpastSubmit.disabled = true;
		apiFetch('/admin/leave/requests/add-past', {
			method: 'POST', headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: adminState.token, employee_id: adminAddpastEmployeeId.value, start_date: adminAddpastStart.value, end_date: adminAddpastEnd.value, notes: adminAddpastNotes.value })
		}).then(function(){
			toast('تم تسجيل الإجازة السابقة بنجاح.');
			adminAddpastEmployeeInput.value = ''; adminAddpastEmployeeId.value = '';
			adminAddpastStart.value = ''; adminAddpastEnd.value = ''; adminAddpastNotes.value = ''; adminAddpastDaysPreview.textContent = '';
			loadAdminBalances();
			showAdminLeaveSubtab('requests');
			loadAdminLeaveRequests();
		}).catch(function(err){
			adminAddpastMsg.hidden = false; adminAddpastMsg.className = 'et-inline-msg et-inline-msg--error';
			adminAddpastMsg.textContent = typeof err === 'string' ? err : 'تعذر تنفيذ العملية.';
		}).then(function(){ adminAddpastSubmit.disabled = false; });
	});

	// ---- تبويب "الإجازات المرضية" ----
	var adminSickFilterEmployeeInput = document.getElementById('et-admin-sick-filter-employee-input');
	var adminSickFilterEmployee = document.getElementById('et-admin-sick-filter-employee');
	var adminSickFilterEmployeeResults = document.getElementById('et-admin-sick-filter-employee-results');
	var adminSickFilterStatus = document.getElementById('et-admin-sick-filter-status');
	var adminSickLoading = document.getElementById('et-admin-sick-loading');
	var adminSickEmpty = document.getElementById('et-admin-sick-empty');
	var adminSickListEl = document.getElementById('et-admin-sick-list');

	function loadAdminSickRequests(){
		adminSickLoading.hidden = false; adminSickEmpty.hidden = true; adminSickListEl.innerHTML = '';
		var qs = 'token=' + encodeURIComponent(adminState.token);
		if(adminSickFilterEmployee.value) qs += '&employee_id=' + encodeURIComponent(adminSickFilterEmployee.value);
		if(adminSickFilterStatus.value) qs += '&status=' + encodeURIComponent(adminSickFilterStatus.value);
		apiFetch('/admin/sick-leave/requests?' + qs).then(function(data){
			adminSickLoading.hidden = true;
			var items = data.requests || [];
			if(!items.length){ adminSickEmpty.hidden = false; return; }
			items.forEach(function(r){ adminSickListEl.appendChild(buildAdminSickCard(r)); });
		}).catch(function(){
			adminSickLoading.hidden = true; adminSickEmpty.hidden = false;
			adminSickEmpty.textContent = 'تعذر تحميل الطلبات.';
		});
	}

	function buildAdminSickCard(r){
		var box = document.createElement('div');
		box.className = 'et-admin-task';
		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = r.employee_name + ' — من ' + r.start_date + ' إلى ' + r.end_date + ' (' + r.days_count + ' يوم)';
		box.appendChild(title);
		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var badge = document.createElement('span');
		badge.className = perfBadgeClass(adminLeaveStatusColor(r.status));
		badge.textContent = r.status_label;
		meta.appendChild(badge);
		box.appendChild(meta);
		if(r.notes){ var n = document.createElement('div'); n.className = 'et-task-desc'; n.textContent = '📝 ' + r.notes; box.appendChild(n); }
		if(r.attachment_url){
			var att = document.createElement('div'); att.className = 'et-task-desc';
			var link = document.createElement('a'); link.href = r.attachment_url; link.target = '_blank'; link.rel = 'noopener';
			link.textContent = '📎 عرض الملف المرفق' + (r.attachment_name ? (': ' + r.attachment_name) : '');
			att.appendChild(link); box.appendChild(att);
		}
		if(r.status === 'rejected' && r.rejection_reason){ var rr = document.createElement('div'); rr.className = 'et-task-desc'; rr.textContent = '❌ سبب الرفض: ' + r.rejection_reason; box.appendChild(rr); }
		if(r.status === 'pending'){
			box.appendChild(buildAdminDecideButtons(function(){
				apiFetch('/admin/sick-leave/requests/decide', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, id: r.id, status: 'approved' })
				}).then(function(){ toast('تمت الموافقة على الطلب.'); loadAdminSickRequests(); }).catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر تنفيذ العملية.'); });
			}, function(reason){
				apiFetch('/admin/sick-leave/requests/decide', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, id: r.id, status: 'rejected', rejection_reason: reason })
				}).then(function(){ toast('تم رفض الطلب.'); loadAdminSickRequests(); }).catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر تنفيذ العملية.'); });
			}));
		}
		return box;
	}

	// ---- تبويب "الاستئذانات" ----
	var adminPermissionFilterEmployeeInput = document.getElementById('et-admin-permission-filter-employee-input');
	var adminPermissionFilterEmployee = document.getElementById('et-admin-permission-filter-employee');
	var adminPermissionFilterEmployeeResults = document.getElementById('et-admin-permission-filter-employee-results');
	var adminPermissionFilterStatus = document.getElementById('et-admin-permission-filter-status');
	var adminPermissionLoading = document.getElementById('et-admin-permission-loading');
	var adminPermissionEmpty = document.getElementById('et-admin-permission-empty');
	var adminPermissionListEl = document.getElementById('et-admin-permission-list');

	function loadAdminPermissionRequests(){
		adminPermissionLoading.hidden = false; adminPermissionEmpty.hidden = true; adminPermissionListEl.innerHTML = '';
		var qs = 'token=' + encodeURIComponent(adminState.token);
		if(adminPermissionFilterEmployee.value) qs += '&employee_id=' + encodeURIComponent(adminPermissionFilterEmployee.value);
		if(adminPermissionFilterStatus.value) qs += '&status=' + encodeURIComponent(adminPermissionFilterStatus.value);
		apiFetch('/admin/permission/requests?' + qs).then(function(data){
			adminPermissionLoading.hidden = true;
			var items = data.requests || [];
			if(!items.length){ adminPermissionEmpty.hidden = false; return; }
			items.forEach(function(r){ adminPermissionListEl.appendChild(buildAdminPermissionCard(r)); });
		}).catch(function(){
			adminPermissionLoading.hidden = true; adminPermissionEmpty.hidden = false;
			adminPermissionEmpty.textContent = 'تعذر تحميل الطلبات.';
		});
	}

	function buildAdminPermissionCard(r){
		var box = document.createElement('div');
		box.className = 'et-admin-task';
		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = r.employee_name + ' — ' + r.perm_date + ' من ' + r.time_out + (r.time_return ? (' إلى ' + r.time_return) : ' (وقت العودة غير محدد)');
		box.appendChild(title);
		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var badge = document.createElement('span');
		badge.className = perfBadgeClass(adminLeaveStatusColor(r.status));
		badge.textContent = r.status_label;
		meta.appendChild(badge);
		box.appendChild(meta);
		if(r.reason){ var rs = document.createElement('div'); rs.className = 'et-task-desc'; rs.textContent = '🗒️ السبب: ' + r.reason; box.appendChild(rs); }
		if(r.notes){ var n = document.createElement('div'); n.className = 'et-task-desc'; n.textContent = '📝 ' + r.notes; box.appendChild(n); }
		if(r.status === 'rejected' && r.rejection_reason){ var rr = document.createElement('div'); rr.className = 'et-task-desc'; rr.textContent = '❌ سبب الرفض: ' + r.rejection_reason; box.appendChild(rr); }
		if(r.status === 'pending'){
			box.appendChild(buildAdminDecideButtons(function(){
				apiFetch('/admin/permission/requests/decide', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, id: r.id, status: 'approved' })
				}).then(function(){ toast('تمت الموافقة على الطلب.'); loadAdminPermissionRequests(); }).catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر تنفيذ العملية.'); });
			}, function(reason){
				apiFetch('/admin/permission/requests/decide', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, id: r.id, status: 'rejected', rejection_reason: reason })
				}).then(function(){ toast('تم رفض الطلب.'); loadAdminPermissionRequests(); }).catch(function(err){ alert(typeof err === 'string' ? err : 'تعذر تنفيذ العملية.'); });
			}));
		}
		return box;
	}

	function loadAdminTeam(){
		teamLoading.hidden = false;
		teamList.innerHTML = '';
		apiFetch('/admin/team?token=' + encodeURIComponent(adminState.token)).then(function(data){
			teamLoading.hidden = true;
			(data.team || []).forEach(function(m){
				var card = document.createElement('div');
				card.className = 'et-team-card';
				var head = document.createElement('div');
				head.className = 'et-team-card-head';
				var nameEl = document.createElement('div');
				nameEl.className = 'et-team-card-name';
				nameEl.textContent = m.name;
				head.appendChild(nameEl);
				if(m.performance_score !== null){
					var badge = document.createElement('span');
					badge.className = 'et-perf-badge et-perf-badge--' + m.performance_color;
					badge.textContent = m.performance_score + '٪ ' + m.performance_level;
					head.appendChild(badge);
				}
				card.appendChild(head);
				var stats = document.createElement('div');
				stats.className = 'et-team-card-stats';
				stats.innerHTML = '<span>مهام نشطة: <b>' + m.active_tasks + '</b></span><span>مكتملة هذا الأسبوع: <b>' + m.done_this_week + '</b></span>';
				card.appendChild(stats);
				teamList.appendChild(card);
			});
		}).catch(function(){ teamLoading.hidden = true; });
	}

	/* ---------- تقرير أداء المهام الأسبوعي ("📈 تقرير المهام") ---------- */

	function buildWeeklyReportCard(row){
		var card = document.createElement('div');
		card.className = 'et-perf-card';

		var head = document.createElement('div');
		head.className = 'et-perf-head';
		var nameEl = document.createElement('div');
		nameEl.className = 'et-perf-name';
		nameEl.textContent = row.name;
		head.appendChild(nameEl);
		var scoreEl = document.createElement('div');
		scoreEl.className = 'et-perf-score';
		scoreEl.textContent = row.completion_percent + '٪';
		head.appendChild(scoreEl);
		card.appendChild(head);

		var bar = document.createElement('div');
		bar.className = 'et-perf-bar';
		var fill = document.createElement('div');
		fill.className = 'et-perf-bar-fill';
		fill.style.width = row.completion_percent + '%';
		fill.style.background = row.completion_percent >= 80 ? '#1F9D7C' : (row.completion_percent >= 50 ? '#E2A93B' : '#D6483F');
		bar.appendChild(fill);
		card.appendChild(bar);

		var grid = document.createElement('div');
		grid.className = 'et-perf-breakdown';

		var detailBox = document.createElement('div');
		detailBox.style.display = 'none';
		detailBox.style.marginTop = '10px';
		detailBox.style.background = 'var(--et-surface)';
		detailBox.style.border = '1px solid var(--et-line)';
		detailBox.style.borderRadius = '9px';
		detailBox.style.padding = '10px 12px';
		detailBox.style.fontSize = '12.5px';
		var openCat = null;

		function metric(label, value, tasksKey){
			var m = document.createElement('div'); m.className = 'et-perf-metric';
			m.style.cursor = 'pointer';
			var l = document.createElement('div'); l.className = 'et-perf-metric-label'; l.textContent = label;
			var v = document.createElement('div'); v.className = 'et-perf-metric-value'; v.style.textDecoration = 'underline dotted'; v.textContent = value;
			m.appendChild(l); m.appendChild(v);
			m.addEventListener('click', function(){
				if(openCat === tasksKey){
					detailBox.style.display = 'none';
					openCat = null;
					return;
				}
				var tasks = row[tasksKey] || [];
				detailBox.innerHTML = '';
				var title = document.createElement('div');
				title.style.fontWeight = '700'; title.style.marginBottom = '6px';
				title.textContent = label + ':';
				detailBox.appendChild(title);
				if(!tasks.length){
					var empty = document.createElement('div');
					empty.style.color = 'var(--et-muted)';
					empty.textContent = 'لا توجد مهام بهذا التصنيف.';
					detailBox.appendChild(empty);
				} else {
					var ul = document.createElement('ul');
					ul.style.margin = '0'; ul.style.paddingRight = '16px';
					tasks.forEach(function(t){
						var li = document.createElement('li');
						li.textContent = t.title + ' (' + t.day_label + ' — أسبوع ' + t.week_start_date + ')';
						ul.appendChild(li);
					});
					detailBox.appendChild(ul);
				}
				detailBox.style.display = '';
				openCat = tasksKey;
			});
			return m;
		}
		grid.appendChild(metric('المهام المسندة', row.assigned, 'assigned_tasks'));
		grid.appendChild(metric('المنجزة', row.completed, 'completed_tasks'));
		grid.appendChild(metric('متأخرة (تاريخ الاستحقاق)', row.delayed_due, 'delayed_due_tasks'));
		grid.appendChild(metric('متأخرة (يوم العمل المحدد)', row.delayed_day, 'delayed_day_tasks'));
		card.appendChild(grid);
		card.appendChild(detailBox);

		return card;
	}

	function loadAdminWeeklyReport(){
		if(!adminReportDateFrom.value){ adminReportDateFrom.value = currentWeekStartISO(); }
		if(!adminReportDateTo.value){ adminReportDateTo.value = adminReportDateFrom.value; }
		adminReportLoading.hidden = false;
		adminReportEmpty.hidden = true;
		adminReportList.innerHTML = '';
		var qs = 'token=' + encodeURIComponent(adminState.token)
			+ '&date_from=' + encodeURIComponent(adminReportDateFrom.value)
			+ '&date_to=' + encodeURIComponent(adminReportDateTo.value);
		if(adminReportFilterEmployee.value) qs += '&employee_id=' + encodeURIComponent(adminReportFilterEmployee.value);
		apiFetch('/admin/weekly-task-report?' + qs).then(function(data){
			adminReportLoading.hidden = true;
			var items = data.items || [];
			if(!items.length){ adminReportEmpty.hidden = false; return; }
			items.forEach(function(row){ adminReportList.appendChild(buildWeeklyReportCard(row)); });
		}).catch(function(){
			adminReportLoading.hidden = true;
			adminReportEmpty.hidden = false;
			adminReportEmpty.textContent = 'تعذر تحميل التقرير.';
		});
	}
	setupEmployeeAutocomplete(adminReportFilterEmployeeInput, adminReportFilterEmployee, adminReportFilterEmployeeResults, loadAdminWeeklyReport);
	adminReportDateFrom.addEventListener('change', loadAdminWeeklyReport);
	adminReportDateTo.addEventListener('change', loadAdminWeeklyReport);

	function loadAdminAudit(){
		auditLoading.hidden = false;
		auditEmpty.hidden = true;
		auditList.innerHTML = '';
		apiFetch('/admin/audit-log?token=' + encodeURIComponent(adminState.token)).then(function(data){
			auditLoading.hidden = true;
			var items = data.items || [];
			auditEmpty.hidden = items.length > 0;
			items.forEach(function(l){
				var row = document.createElement('div');
				row.className = 'et-audit-item';
				var timeEl = document.createElement('div');
				timeEl.className = 'et-audit-time'; timeEl.textContent = l.date;
				var textEl = document.createElement('div');
				textEl.textContent = l.message;
				row.appendChild(timeEl); row.appendChild(textEl);
				auditList.appendChild(row);
			});
		}).catch(function(){ auditLoading.hidden = true; });
	}

	/* ---------- لوحة القيادة الموحّدة ("🏠 لوحة القيادة") ---------- */

	var DASH_COUNT_META = [
		['total', 'إجمالي المهام', ''],
		['in_progress', 'قيد التنفيذ', 'blue'],
		['stuck', 'متوقفة', 'red'],
		['waiting_admin', 'بانتظار الإدارة', 'orange'],
		['done', 'مكتملة', 'green'],
		['not_started', 'لم تبدأ', 'gray']
	];

	function loadAdminDashboard(){
		dashLoading.hidden = false;
		apiFetch('/admin/dashboard?token=' + encodeURIComponent(adminState.token)).then(function(data){
			dashLoading.hidden = true;
			renderDashCounts(data.counts || {});
			renderDashNowDoing(data.now_doing || []);
			renderDashProblems(data.problems || []);
			renderDashProjects(data.projects || []);
			renderDashTimeline(data.timeline || []);
		}).catch(function(){
			dashLoading.hidden = true;
			dashLoading.hidden = false;
			dashLoading.textContent = 'تعذر تحميل لوحة القيادة.';
		});
	}

	function renderDashCounts(counts){
		dashCounts.innerHTML = '';
		DASH_COUNT_META.forEach(function(meta){
			var card = document.createElement('div');
			card.className = 'et-dash-count-card' + (meta[2] ? ' et-dash-count-card--' + meta[2] : '');
			var num = document.createElement('div');
			num.className = 'et-dash-count-num';
			num.textContent = counts[meta[0]] || 0;
			var label = document.createElement('div');
			label.className = 'et-dash-count-label';
			label.textContent = meta[1];
			card.appendChild(num);
			card.appendChild(label);
			dashCounts.appendChild(card);
		});
	}

	function renderDashNowDoing(items){
		dashNowDoing.innerHTML = '';
		dashNowDoingEmpty.hidden = items.length > 0;
		items.forEach(function(it){
			var row = document.createElement('div');
			row.className = 'et-dash-now-row';
			var nameEl = document.createElement('div');
			nameEl.className = 'et-dash-now-name';
			nameEl.textContent = it.employee_name;
			var taskEl = document.createElement('div');
			taskEl.className = 'et-dash-now-task';
			taskEl.textContent = it.task_title + (it.work_status_label ? ' · ' + it.work_status_label : '');
			var barWrap = document.createElement('div');
			barWrap.className = 'et-dash-now-bar';
			var barFill = document.createElement('div');
			barFill.className = 'et-dash-now-bar-fill';
			barFill.style.width = it.progress_percent + '%';
			barWrap.appendChild(barFill);
			var pctEl = document.createElement('div');
			pctEl.className = 'et-dash-now-pct';
			pctEl.textContent = it.progress_percent + '٪';
			row.appendChild(nameEl);
			row.appendChild(taskEl);
			row.appendChild(barWrap);
			row.appendChild(pctEl);
			dashNowDoing.appendChild(row);
		});
	}

	function renderDashProblems(items){
		dashProblems.innerHTML = '';
		dashProblemsEmpty.hidden = items.length > 0;
		items.forEach(function(it){
			var row = document.createElement('div');
			row.className = 'et-dash-problem-row';
			var titleEl = document.createElement('div');
			titleEl.className = 'et-dash-problem-title';
			titleEl.textContent = it.task_title + ' · ' + it.employee_name;
			var descEl = document.createElement('div');
			descEl.className = 'et-dash-problem-desc';
			descEl.textContent = it.description;
			row.appendChild(titleEl);
			row.appendChild(descEl);
			row.addEventListener('click', function(){ showAdminTab('view'); });
			dashProblems.appendChild(row);
		});
	}

	function renderDashProjects(items){
		dashProjects.innerHTML = '';
		dashProjectsEmpty.hidden = items.length > 0;
		items.forEach(function(p){
			var row = document.createElement('div');
			row.className = 'et-dash-project-row';
			var titleEl = document.createElement('div');
			titleEl.className = 'et-dash-project-title';
			titleEl.textContent = p.title;
			var barWrap = document.createElement('div');
			barWrap.className = 'et-dash-now-bar';
			var barFill = document.createElement('div');
			barFill.className = 'et-dash-now-bar-fill';
			barFill.style.width = p.progress_percent + '%';
			barWrap.appendChild(barFill);
			var pctEl = document.createElement('div');
			pctEl.className = 'et-dash-now-pct';
			pctEl.textContent = p.done_count + '/' + p.tasks_count;
			row.appendChild(titleEl);
			row.appendChild(barWrap);
			row.appendChild(pctEl);
			row.addEventListener('click', function(){ showAdminTab('projects'); openProjectDetail(p.id); });
			dashProjects.appendChild(row);
		});
	}

	function renderDashTimeline(items){
		dashTimeline.innerHTML = '';
		dashTimelineEmpty.hidden = items.length > 0;
		items.forEach(function(it){
			var row = document.createElement('div');
			row.className = 'et-dash-timeline-row';
			var timeEl = document.createElement('div');
			timeEl.className = 'et-dash-timeline-time';
			timeEl.textContent = it.time;
			var textEl = document.createElement('div');
			textEl.className = 'et-dash-timeline-text';
			var b = document.createElement('b'); b.textContent = it.employee_name + ' ';
			textEl.appendChild(b);
			textEl.appendChild(document.createTextNode(it.work_status_label + ' — ' + it.task_title + ' (' + it.progress_percent + '٪)'));
			row.appendChild(timeEl);
			row.appendChild(textEl);
			dashTimeline.appendChild(row);
		});
	}


	function populateAdminEmployeeSelects(){
		if(!state.employees.length){
			apiFetch('/employees').then(function(data){
				state.employees = data.employees || [];
			}).catch(function(){});
		}
	}

	function setupEmployeeAutocomplete(inputEl, hiddenEl, resultsEl, onChange){
		inputEl.addEventListener('input', function(){
			var q = inputEl.value.trim();
			hiddenEl.value = '';
			if(typeof onChange === 'function') onChange();
			resultsEl.innerHTML = '';
			if(!q){ return; }
			var matches = state.employees.filter(function(e){
				return e.name.indexOf(q) !== -1;
			}).slice(0, 8);
			matches.forEach(function(e){
				var li = document.createElement('li');
				li.innerHTML = '<span>' + e.name + '</span><span class="dept">' + (e.department||'') + '</span>';
				/** mousedown (لا click) + preventDefault: يمنع الحقل من فقدان التركيز (blur) قبل أن
				 *  يُنفَّذ الاختيار، وهو سبب شائع لظهور مشكلة "يختار الاسم لكن ما يثبت" في القوائم
				 *  المبنية بـ input+ul بدل <select> — إذ كان blur يمسح القائمة أحيانًا قبل اكتمال click. */
				li.addEventListener('mousedown', function(e2){
					e2.preventDefault();
					inputEl.value = e.name;
					hiddenEl.value = e.id;
					resultsEl.innerHTML = '';
					if(typeof onChange === 'function') onChange();
				});
				resultsEl.appendChild(li);
			});
		});
		inputEl.addEventListener('blur', function(){
			setTimeout(function(){ resultsEl.innerHTML = ''; }, 150);
		});
	}

	setupEmployeeAutocomplete(adminFilterEmployeeInput, adminFilterEmployee, adminFilterEmployeeResults, applyAdminFilter);
	setupEmployeeAutocomplete(adminSentFilterEmployeeInput, adminSentFilterEmployee, adminSentFilterEmployeeResults, loadAdminSentUpdates);
	setupEmployeeAutocomplete(adminAddEmployeeInput, adminAddEmployee, adminAddEmployeeResults);
	setupEmployeeAutocomplete(adminLeaveFilterEmployeeInput, adminLeaveFilterEmployee, adminLeaveFilterEmployeeResults, loadAdminLeaveRequests);
	setupEmployeeAutocomplete(adminAddpastEmployeeInput, adminAddpastEmployeeId, adminAddpastEmployeeResults);
	setupEmployeeAutocomplete(adminSickFilterEmployeeInput, adminSickFilterEmployee, adminSickFilterEmployeeResults, loadAdminSickRequests);
	setupEmployeeAutocomplete(adminPermissionFilterEmployeeInput, adminPermissionFilterEmployee, adminPermissionFilterEmployeeResults, loadAdminPermissionRequests);
	adminLeaveFilterStatus.addEventListener('change', loadAdminLeaveRequests);
	adminSickFilterStatus.addEventListener('change', loadAdminSickRequests);
	adminPermissionFilterStatus.addEventListener('change', loadAdminPermissionRequests);
	adminFilterWeek.addEventListener('change', loadAdminTasks);

	var adminTasksCache = [];

	function loadAdminTasks(){
		adminTasksLoading.hidden = false;
		adminTasksEmpty.hidden = true;
		adminTasksList.innerHTML = '';
		var qs = 'token=' + encodeURIComponent(adminState.token);
		if(adminFilterWeek.value) qs += '&week_start=' + encodeURIComponent(adminFilterWeek.value);
		apiFetch('/admin/weekly-tasks?' + qs).then(function(data){
			adminTasksLoading.hidden = true;
			adminTasksCache = data.tasks || [];
			applyAdminFilter();
		}).catch(function(err){
			adminTasksLoading.hidden = true;
			adminTasksEmpty.hidden = false;
			adminTasksEmpty.textContent = typeof err === 'string' ? err : 'تعذر تحميل المهام.';
		});
	}

	function applyAdminFilter(){
		var tasks = adminTasksCache;
		var empFilter = adminFilterEmployee.value;
		if(empFilter){ tasks = tasks.filter(function(t){ return String(t.employee_id) === String(empFilter); }); }
		if(!tasks.length){ adminTasksList.innerHTML = ''; adminKanbanBoard.innerHTML = ''; adminTasksEmpty.hidden = false; return; }
		adminTasksEmpty.hidden = true;
		if(adminViewMode === 'kanban'){ renderKanbanBoard(tasks); } else { renderAdminTasks(tasks); }
	}

	function setAdminViewMode(mode){
		adminViewMode = mode;
		viewToggleList.className = 'et-view-toggle-btn' + (mode === 'list' ? ' et-view-toggle-btn--active' : '');
		viewToggleKanban.className = 'et-view-toggle-btn' + (mode === 'kanban' ? ' et-view-toggle-btn--active' : '');
		adminTasksList.hidden = mode !== 'list';
		adminKanbanBoard.hidden = mode !== 'kanban';
		applyAdminFilter();
	}
	viewToggleList.addEventListener('click', function(){ setAdminViewMode('list'); });
	viewToggleKanban.addEventListener('click', function(){ setAdminViewMode('kanban'); });

	/** يحدّد عمود Kanban الذي تنتمي له المهمة، بنفس منطق تصنيف لوحة القيادة (لا حالة تخزين إضافية) */
	function kanbanColumnFor(t){
		if(t.status === 'done') return 'done';
		if(t.status === 'review') return 'review';
		var latest = t.latest_update;
		if(latest && latest.has_problem) return 'stuck';
		if((t.progress_percent || 0) > 0) return 'in_progress';
		return 'not_started';
	}

	var KANBAN_COLUMNS = [
		{ key: 'not_started', label: '🆕 لم تبدأ', droppable: true },
		{ key: 'in_progress', label: '⚙️ قيد التنفيذ', droppable: false },
		{ key: 'stuck', label: '⚠️ متوقفة', droppable: false },
		{ key: 'review', label: '🏷 مراجعة', droppable: false },
		{ key: 'done', label: '✅ مكتملة', droppable: true }
	];

	/** لوحة Kanban بسحب وإفلات حقيقي (HTML5 Drag & Drop الأصلي، بدون أي مكتبة خارجية). الأعمدة الوسطى
	 *  (قيد التنفيذ/متوقفة/مراجعة) محسوبة تلقائيًا من البيانات فلا تقبل إفلاتًا يدويًا؛ فقط "لم تبدأ" و"مكتملة"
	 *  قابلتان للسحب لأن لهما إجراء API مباشر وواضح (إعادة ضبط / اعتماد إنجاز). */
	function renderKanbanBoard(tasks){
		adminKanbanBoard.innerHTML = '';
		var grouped = {};
		KANBAN_COLUMNS.forEach(function(c){ grouped[c.key] = []; });
		tasks.forEach(function(t){ grouped[kanbanColumnFor(t)].push(t); });

		KANBAN_COLUMNS.forEach(function(col){
			var colEl = document.createElement('div');
			colEl.className = 'et-kanban-col';
			colEl.dataset.colKey = col.key;

			var head = document.createElement('div');
			head.className = 'et-kanban-col-head';
			var labelEl = document.createElement('span'); labelEl.textContent = col.label;
			var countEl = document.createElement('span'); countEl.className = 'et-kanban-col-count'; countEl.textContent = grouped[col.key].length;
			head.appendChild(labelEl); head.appendChild(countEl);
			colEl.appendChild(head);

			if(!grouped[col.key].length){
				var hint = document.createElement('div');
				hint.className = 'et-kanban-empty-hint';
				hint.textContent = 'لا توجد مهام';
				colEl.appendChild(hint);
			}

			grouped[col.key].forEach(function(t){
				var card = document.createElement('div');
				card.className = 'et-kanban-card';
				card.draggable = true;
				card.dataset.taskId = t.id;
				var titleEl = document.createElement('div');
				titleEl.className = 'et-kanban-card-title';
				titleEl.textContent = t.title;
				var metaEl = document.createElement('div');
				metaEl.className = 'et-kanban-card-meta';
				metaEl.innerHTML = '<span>' + t.employee_name + '</span><span>' + t.progress_percent + '٪</span>';
				card.appendChild(titleEl);
				card.appendChild(metaEl);
				if(t.urgency){
					var urg = document.createElement('div');
					urg.className = 'et-urgency-badge et-urgency-badge--' + t.urgency.level;
					urg.style.marginTop = '5px';
					urg.textContent = '⏰ ' + t.urgency.label;
					card.appendChild(urg);
				}
				card.addEventListener('dragstart', function(e){
					card.classList.add('et-kanban-card--dragging');
					e.dataTransfer.setData('text/plain', String(t.id));
					e.dataTransfer.effectAllowed = 'move';
				});
				card.addEventListener('dragend', function(){ card.classList.remove('et-kanban-card--dragging'); });
				colEl.appendChild(card);
			});

			if(col.droppable){
				colEl.addEventListener('dragover', function(e){ e.preventDefault(); colEl.classList.add('et-kanban-col--dragover'); });
				colEl.addEventListener('dragleave', function(){ colEl.classList.remove('et-kanban-col--dragover'); });
				colEl.addEventListener('drop', function(e){
					e.preventDefault();
					colEl.classList.remove('et-kanban-col--dragover');
					var taskId = e.dataTransfer.getData('text/plain');
					var task = tasks.find(function(t){ return String(t.id) === taskId; });
					if(!task) return;
					var fromCol = kanbanColumnFor(task);
					if(fromCol === col.key) return;
					handleKanbanDrop(task, col.key);
				});
			} else {
				colEl.addEventListener('dragover', function(e){ e.preventDefault(); });
				colEl.addEventListener('drop', function(e){
					e.preventDefault();
					toast('حالة "' + col.label + '" تُحسب تلقائيًا من التحديثات، ولا يمكن سحب مهمة إليها مباشرة.');
				});
			}

			adminKanbanBoard.appendChild(colEl);
		});
	}

	/** ينفّذ الإجراء الفعلي عند إفلات بطاقة على "لم تبدأ" (إعادة ضبط) أو "مكتملة" (اعتماد/إنهاء فوري) */
	function handleKanbanDrop(task, targetKey){
		if(targetKey === 'done'){
			var call = task.status === 'review'
				? apiFetch('/admin/weekly-tasks/approve', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ token: adminState.token, task_id: task.id }) })
				: apiFetch('/admin/weekly-tasks/status', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ token: adminState.token, task_id: task.id, completed: '1' }) });
			call.then(function(){ loadAdminTasks(); }).catch(function(){ toast('تعذر تحديث حالة المهمة.'); });
		} else if(targetKey === 'not_started'){
			apiFetch('/admin/weekly-tasks/status', {
				method: 'POST', headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: adminState.token, task_id: task.id, completed: '' })
			}).then(function(){ loadAdminTasks(); }).catch(function(){ toast('تعذر تحديث حالة المهمة.'); });
		}
	}

	/** إشعار عائم بسيط لأخطاء/ملاحظات لوحة Kanban، بدون الاعتماد على alert() المزعج */
	var toastTimer = null;
	function toast(message){
		var el = document.getElementById('et-toast');
		if(!el){
			el = document.createElement('div');
			el.id = 'et-toast';
			el.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#1c1f26;color:#fff;padding:10px 18px;border-radius:999px;font-size:12.5px;z-index:999;box-shadow:0 6px 20px rgba(0,0,0,.2);';
			document.body.appendChild(el);
		}
		el.textContent = message;
		el.style.display = 'block';
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function(){ el.style.display = 'none'; }, 2500);
	}

	function renderAdminTasks(tasks){
		adminTasksList.innerHTML = '';
		var groups = {}, order = [];
		tasks.forEach(function(t){
			if(!groups[t.employee_name]){ groups[t.employee_name] = []; order.push(t.employee_name); }
			groups[t.employee_name].push(t);
		});
		order.forEach(function(name){
			var heading = document.createElement('div');
			heading.className = 'et-admin-emp-heading';
			heading.textContent = name;
			adminTasksList.appendChild(heading);
			groups[name].forEach(function(t){ adminTasksList.appendChild(buildAdminTaskCard(t)); });
		});
	}

	function buildAdminTaskCard(task){
		var box = document.createElement('div');
		box.className = 'et-admin-task';

		var top = document.createElement('div');
		top.className = 'et-admin-task-top';

		var title = document.createElement('div');
		title.className = 'et-admin-task-title' + (task.status === 'done' ? ' et-admin-task-title--done' : '');
		title.textContent = task.title;

		var checkbox = document.createElement('input');
		checkbox.type = 'checkbox';
		checkbox.checked = task.status === 'done';
		checkbox.addEventListener('change', function(){
			var completed = checkbox.checked;
			title.className = 'et-admin-task-title' + (completed ? ' et-admin-task-title--done' : '');
			apiFetch('/admin/weekly-tasks/status', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: adminState.token, task_id: task.id, completed: completed ? '1' : '0' })
			}).then(function(){
				var newProgress = completed ? 100 : 0;
				progFill.style.width = newProgress + '%';
				progLabel.textContent = newProgress + '٪';
				membersBox.querySelectorAll('.et-admin-member-bar-fill').forEach(function(el){ el.style.width = newProgress + '%'; });
				membersBox.querySelectorAll('.et-admin-member-pct').forEach(function(el){ el.textContent = newProgress + '٪'; });
			}).catch(function(){
				checkbox.checked = !completed;
				title.className = 'et-admin-task-title' + (checkbox.checked ? ' et-admin-task-title--done' : '');
			});
		});

		var body = document.createElement('div');
		body.style.flex = '1';
		body.appendChild(title);

		if(task.description){
			var desc = document.createElement('div');
			desc.className = 'et-task-desc';
			desc.textContent = task.description;
			body.appendChild(desc);
		}

		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var dayBadge = document.createElement('span');
		dayBadge.textContent = '📅 ' + task.day_label;
		meta.appendChild(dayBadge);
		var pill = document.createElement('span');
		pill.className = 'et-priority-pill et-priority-pill--' + task.priority;
		pill.textContent = task.priority_label;
		meta.appendChild(pill);
		body.appendChild(meta);

		if(task.project){
			var projBadge = document.createElement('span');
			projBadge.className = 'et-project-badge-inline';
			projBadge.textContent = '🗺️ ' + task.project.title;
			projBadge.addEventListener('click', function(){ showAdminTab('projects'); openProjectDetail(task.project.id); });
			body.appendChild(projBadge);
		}

		if(task.urgency){
			var urgBadge = document.createElement('span');
			urgBadge.className = 'et-urgency-badge et-urgency-badge--' + task.urgency.level;
			urgBadge.textContent = '⏰ ' + task.urgency.label;
			body.appendChild(urgBadge);
		}

		if(task.status === 'review'){
			var reviewBadge = document.createElement('div');
			reviewBadge.className = 'et-review-badge';
			reviewBadge.textContent = '🏷 بانتظار اعتماد الإدارة النهائي';
			body.appendChild(reviewBadge);
			var approveBtn = document.createElement('button');
			approveBtn.type = 'button';
			approveBtn.className = 'et-approve-btn';
			approveBtn.textContent = '🏷 اعتماد نهائي وإنهاء المهمة';
			approveBtn.addEventListener('click', function(){
				approveBtn.disabled = true;
				apiFetch('/admin/weekly-tasks/approve', {
					method: 'POST', headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, task_id: task.id })
				}).then(function(){
					title.className = 'et-admin-task-title et-admin-task-title--done';
					checkbox.checked = true;
					reviewBadge.remove(); approveBtn.remove();
				}).catch(function(){ approveBtn.disabled = false; });
			});
			body.appendChild(approveBtn);
		}

		// شريط نسبة الإنجاز الفعلي + آخر تحديث رفعه الموظف على هذه المهمة تحديدًا
		var progress = task.progress_percent || 0;
		var progWrap = document.createElement('div');
		progWrap.className = 'et-task-progress-wrap';
		var progBar = document.createElement('div');
		progBar.className = 'et-task-progress-bar';
		var progFill = document.createElement('div');
		progFill.className = 'et-task-progress-fill';
		progFill.style.width = progress + '%';
		progBar.appendChild(progFill);
		var progLabel = document.createElement('div');
		progLabel.className = 'et-task-progress-label';
		progLabel.textContent = progress + '٪';
		progWrap.appendChild(progBar);
		progWrap.appendChild(progLabel);
		body.appendChild(progWrap);

		// أعضاء الفريق: كل عضو بنسبة إنجاز مستقلة + دوره بالمهمة، مع إمكانية إضافة/إزالة عضو لتتحول المهمة لجماعية
		var membersBox = document.createElement('div');
		membersBox.className = 'et-admin-members-box';

		function renderMembers(members){
			membersBox.innerHTML = '';
			(members || []).forEach(function(m){
				var row = document.createElement('div');
				row.className = 'et-admin-member-row';
				var nameWrap = document.createElement('div');
				nameWrap.className = 'et-admin-member-name';
				nameWrap.textContent = m.name;
				if(m.role_label){
					var roleEl = document.createElement('span');
					roleEl.className = 'et-admin-member-role';
					roleEl.textContent = m.role_label;
					nameWrap.appendChild(roleEl);
				}
				var barWrap = document.createElement('div');
				barWrap.className = 'et-admin-member-bar';
				var barFill = document.createElement('div');
				barFill.className = 'et-admin-member-bar-fill';
				barFill.style.width = (m.progress_percent || 0) + '%';
				barWrap.appendChild(barFill);
				var pctEl = document.createElement('span');
				pctEl.className = 'et-admin-member-pct';
				pctEl.textContent = (m.progress_percent || 0) + '٪';
				row.appendChild(nameWrap);
				row.appendChild(barWrap);
				row.appendChild(pctEl);

				var transferBtn = document.createElement('button');
				transferBtn.type = 'button';
				transferBtn.className = 'et-admin-member-remove';
				transferBtn.textContent = '🔄';
				transferBtn.title = 'نقل المسؤولية لموظف آخر';
				transferBtn.addEventListener('click', function(){
					var newName = prompt('انقل مسؤولية "' + m.name + '" في هذه المهمة إلى (اكتب اسم الموظف بالضبط):');
					if(!newName) return;
					var target = state.employees.find(function(e){ return e.name.trim() === newName.trim(); });
					if(!target){ alert('لم يتم العثور على موظف بهذا الاسم بالضبط.'); return; }
					apiFetch('/admin/weekly-tasks/transfer-member', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ token: adminState.token, task_id: task.id, from_employee_id: m.employee_id, to_employee_id: target.id })
					}).then(function(res){
						task.progress_percent = res.progress_percent;
						progFill.style.width = res.progress_percent + '%';
						progLabel.textContent = res.progress_percent + '٪';
						renderMembers(res.members);
					}).catch(function(){});
				});
				row.appendChild(transferBtn);

				if(members.length > 1){
					var removeBtn = document.createElement('button');
					removeBtn.type = 'button';
					removeBtn.className = 'et-admin-member-remove';
					removeBtn.textContent = '✕';
					removeBtn.title = 'إزالة من المهمة';
					removeBtn.addEventListener('click', function(){
						if(!confirm('إزالة ' + m.name + ' من هذه المهمة؟')) return;
						apiFetch('/admin/weekly-tasks/remove-member', {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify({ token: adminState.token, task_id: task.id, employee_id: m.employee_id })
						}).then(function(res){
							task.progress_percent = res.progress_percent;
							progFill.style.width = res.progress_percent + '%';
							progLabel.textContent = res.progress_percent + '٪';
							renderMembers(res.members);
						}).catch(function(){});
					});
					row.appendChild(removeBtn);
				}
				membersBox.appendChild(row);
			});
		}
		renderMembers(task.members && task.members.length ? task.members : [{ name: task.employee_name, role_label: '', progress_percent: task.progress_percent }]);
		body.appendChild(membersBox);

		var addMemberToggle = document.createElement('button');
		addMemberToggle.type = 'button';
		addMemberToggle.className = 'et-admin-add-member-toggle';
		addMemberToggle.textContent = '➕ إضافة عضو';
		var addMemberForm = document.createElement('div');
		addMemberForm.className = 'et-admin-add-member-form';
		addMemberForm.hidden = true;

		var memberNameInput = document.createElement('input');
		memberNameInput.type = 'text'; memberNameInput.className = 'et-admin-add-member-name';
		memberNameInput.placeholder = 'اسم الموظف'; memberNameInput.autocomplete = 'off';
		var memberIdInput = document.createElement('input');
		memberIdInput.type = 'hidden';
		var memberResults = document.createElement('ul');
		memberResults.className = 'et-search-results et-search-results--overlay';

		var memberRoleInput = document.createElement('input');
		memberRoleInput.type = 'text'; memberRoleInput.className = 'et-admin-add-member-role';
		memberRoleInput.placeholder = 'الدور (اختياري): مراجعة، تصميم…';

		var memberAddBtn = document.createElement('button');
		memberAddBtn.type = 'button';
		memberAddBtn.textContent = 'إضافة';
		memberAddBtn.addEventListener('click', function(){
			if(!memberIdInput.value){ memberNameInput.focus(); return; }
			memberAddBtn.disabled = true;
			apiFetch('/admin/weekly-tasks/add-member', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: adminState.token, task_id: task.id, employee_id: memberIdInput.value, role_label: memberRoleInput.value })
			}).then(function(res){
				task.progress_percent = res.progress_percent;
				progFill.style.width = res.progress_percent + '%';
				progLabel.textContent = res.progress_percent + '٪';
				renderMembers(res.members);
				memberNameInput.value = ''; memberIdInput.value = ''; memberRoleInput.value = '';
				addMemberForm.hidden = true;
				addMemberToggle.textContent = '➕ إضافة عضو';
			}).catch(function(){}).then(function(){ memberAddBtn.disabled = false; });
		});

		var memberInputWrap = document.createElement('div');
		memberInputWrap.style.position = 'relative';
		memberInputWrap.appendChild(memberNameInput);
		memberInputWrap.appendChild(memberIdInput);
		memberInputWrap.appendChild(memberResults);
		setupEmployeeAutocomplete(memberNameInput, memberIdInput, memberResults);

		addMemberForm.appendChild(memberInputWrap);
		addMemberForm.appendChild(memberRoleInput);
		addMemberForm.appendChild(memberAddBtn);

		addMemberToggle.addEventListener('click', function(){
			addMemberForm.hidden = !addMemberForm.hidden;
			addMemberToggle.textContent = addMemberForm.hidden ? '➕ إضافة عضو' : '➖ إخفاء';
		});
		body.appendChild(addMemberToggle);
		body.appendChild(addMemberForm);

		// صف مضغوط لأزرار الوصول السريع (Checklist/مرفقات) بدل عرضها مفتوحة دائمًا
		var adminExtrasRow = document.createElement('div');
		adminExtrasRow.className = 'et-extras-row';
		body.appendChild(adminExtrasRow);

		// Checklist فرعي (الإدارة تقدر تضيف/تبدّل بنود أيضًا)
		var adminChecklistToggle = document.createElement('button');
		adminChecklistToggle.type = 'button';
		adminChecklistToggle.className = 'et-extras-toggle';
		adminExtrasRow.appendChild(adminChecklistToggle);
		var adminChecklistBox = document.createElement('div');
		adminChecklistBox.className = 'et-checklist';
		adminChecklistBox.hidden = true;
		var adminChecklistItemsWrap = document.createElement('div');
		adminChecklistBox.appendChild(adminChecklistItemsWrap);
		function renderAdminChecklist(items){
			adminChecklistItemsWrap.innerHTML = '';
			var done = items.filter(function(i){ return i.done; }).length;
			adminChecklistToggle.textContent = '✅ قائمة الإنجاز (' + done + '/' + items.length + ')';
			items.forEach(function(it){
				var row = document.createElement('div');
				row.className = 'et-checklist-item' + (it.done ? ' et-checklist-item--done' : '');
				var cb = document.createElement('input');
				cb.type = 'checkbox'; cb.checked = it.done;
				cb.addEventListener('change', function(){
					apiFetch('/weekly-tasks/checklist/toggle', {
						method: 'POST', headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ token: adminState.token, task_id: task.id, item_id: it.id, done: cb.checked ? '1' : '' })
					}).then(function(res){ renderAdminChecklist(res.items); }).catch(function(){});
				});
				var span = document.createElement('span'); span.textContent = it.text;
				row.appendChild(cb); row.appendChild(span);
				adminChecklistItemsWrap.appendChild(row);
			});
		}
		renderAdminChecklist(task.checklist || []);
		var adminChecklistAddRow = document.createElement('div');
		adminChecklistAddRow.className = 'et-checklist-add-row';
		var adminChecklistInput = document.createElement('input');
		adminChecklistInput.type = 'text'; adminChecklistInput.placeholder = 'أضف بندًا جديدًا…';
		var adminChecklistAddBtn = document.createElement('button');
		adminChecklistAddBtn.type = 'button'; adminChecklistAddBtn.textContent = 'إضافة';
		adminChecklistAddBtn.addEventListener('click', function(){
			var text = adminChecklistInput.value.trim();
			if(!text) return;
			apiFetch('/weekly-tasks/checklist/add', {
				method: 'POST', headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: adminState.token, task_id: task.id, text: text })
			}).then(function(res){ renderAdminChecklist(res.items); adminChecklistInput.value = ''; }).catch(function(){});
		});
		adminChecklistAddRow.appendChild(adminChecklistInput);
		adminChecklistAddRow.appendChild(adminChecklistAddBtn);
		adminChecklistBox.appendChild(adminChecklistAddRow);
		adminChecklistToggle.addEventListener('click', function(){ adminChecklistBox.hidden = !adminChecklistBox.hidden; });
		adminChecklistBox.hidden = !(task.checklist && task.checklist.length);
		body.appendChild(adminChecklistBox);

		// مرفقات مستقلة على مستوى المهمة
		if(task.attachments && task.attachments.length){
			var adminAttachToggle = document.createElement('button');
			adminAttachToggle.type = 'button';
			adminAttachToggle.className = 'et-extras-toggle';
			adminAttachToggle.textContent = '📎 المرفقات (' + task.attachments.length + ')';
			adminExtrasRow.appendChild(adminAttachToggle);
			var adminAttachBox = document.createElement('div');
			adminAttachBox.className = 'et-task-attachments';
			adminAttachBox.hidden = true;
			task.attachments.forEach(function(a){
				var row = document.createElement('div');
				row.className = 'et-task-attachment-row';
				var link = document.createElement('a');
				link.href = a.url; link.target = '_blank'; link.rel = 'noopener'; link.textContent = a.name;
				row.appendChild(link);
				adminAttachBox.appendChild(row);
			});
			adminAttachToggle.addEventListener('click', function(){ adminAttachBox.hidden = !adminAttachBox.hidden; });
			body.appendChild(adminAttachBox);
		}

		// طلبات المساعدة المعلّقة على هذه المهمة — تبقى ظاهرة دائمًا لأنها تحتاج إجراء
		if(task.pending_help && task.pending_help.length){
			var adminHelpBox = document.createElement('div');
			adminHelpBox.className = 'et-help-pending';
			task.pending_help.forEach(function(h){
				var row = document.createElement('div');
				row.className = 'et-help-pending-row';
				var span = document.createElement('span');
				span.textContent = '🆘 ' + h.from_name + ' ← ' + h.to_name + ': ' + (h.message || '');
				row.appendChild(span);
				var resolveBtn = document.createElement('button');
				resolveBtn.type = 'button'; resolveBtn.textContent = 'تم الحل';
				resolveBtn.addEventListener('click', function(){
					apiFetch('/weekly-tasks/help/resolve', {
						method: 'POST', headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ token: adminState.token, request_id: h.id })
					}).then(function(){ row.remove(); }).catch(function(){});
				});
				row.appendChild(resolveBtn);
				adminHelpBox.appendChild(row);
			});
			body.appendChild(adminHelpBox);
		}

		if(task.latest_update){
			var u = task.latest_update;
			var latestBox = document.createElement('div');
			latestBox.className = 'et-task-latest';
			if(u.work_status_label){
				var statusBadgeEl = document.createElement('span');
				statusBadgeEl.className = 'et-work-status-badge et-work-status-badge--' + (u.work_status || 'in_progress');
				statusBadgeEl.textContent = u.work_status_label;
				latestBox.appendChild(statusBadgeEl);
			}
			var line1 = document.createElement('div');
			var b1 = document.createElement('b'); b1.textContent = 'العمل الحالي: ';
			line1.appendChild(b1);
			line1.appendChild(document.createTextNode(u.current_work || '—'));
			latestBox.appendChild(line1);
			if(u.has_problem && u.problem_description){
				var line2 = document.createElement('div');
				var flag = document.createElement('span'); flag.className = 'et-task-latest-flag'; flag.textContent = '⚠️ مشكلة: ';
				line2.appendChild(flag);
				line2.appendChild(document.createTextNode(u.problem_description));
				latestBox.appendChild(line2);
			}
			if(u.needs_help && u.help_description){
				var line3 = document.createElement('div');
				var flag2 = document.createElement('span'); flag2.className = 'et-task-latest-flag'; flag2.textContent = '🆘 يحتاج مساعدة: ';
				line3.appendChild(flag2);
				line3.appendChild(document.createTextNode(u.help_description));
				latestBox.appendChild(line3);
			}
			var dateLine = document.createElement('div');
			dateLine.style.color = 'var(--et-muted)'; dateLine.style.marginTop = '3px'; dateLine.style.fontSize = '10.5px';
			dateLine.textContent = '🕒 ' + u.date;
			latestBox.appendChild(dateLine);
			body.appendChild(latestBox);
		}

		var timelineToggle = document.createElement('button');
		timelineToggle.type = 'button';
		timelineToggle.className = 'et-task-timeline-toggle';
		timelineToggle.textContent = 'عرض سجل التحديثات';
		var timelineBox = document.createElement('div');
		timelineBox.className = 'et-task-timeline';
		timelineBox.hidden = true;
		var timelineLoaded = false;
		timelineToggle.addEventListener('click', function(){
			timelineBox.hidden = !timelineBox.hidden;
			timelineToggle.textContent = timelineBox.hidden ? 'عرض سجل التحديثات' : 'إخفاء سجل التحديثات';
			if(!timelineBox.hidden && !timelineLoaded){
				timelineBox.innerHTML = 'جارِ التحميل…';
				apiFetch('/admin/weekly-tasks/timeline?token=' + encodeURIComponent(adminState.token) + '&task_id=' + task.id).then(function(data){
					timelineLoaded = true;
					timelineBox.innerHTML = '';
					var updates = data.updates || [];
					if(!updates.length){ timelineBox.textContent = 'لا يوجد تحديثات بعد.'; return; }
					updates.forEach(function(u2){
						var item = document.createElement('div');
						item.className = 'et-task-timeline-item';
						var b = document.createElement('b'); b.textContent = u2.progress_percent + '٪ — ' + (u2.work_status_label || '') + ' — ';
						item.appendChild(b);
						item.appendChild(document.createTextNode((u2.current_work || u2.achievements || '') + ' · ' + u2.date));
						timelineBox.appendChild(item);
					});
				}).catch(function(){ timelineBox.textContent = 'تعذر تحميل السجل.'; });
			}
		});
		body.appendChild(timelineToggle);
		body.appendChild(timelineBox);

		var commentsBox = document.createElement('div');
		commentsBox.className = 'et-admin-comments';
		(task.comments || []).forEach(function(c){ commentsBox.appendChild(buildAdminCommentEl(c.author, c.message, c.date)); });

		var cForm = document.createElement('div');
		cForm.className = 'et-admin-comment-form';
		var cInput = document.createElement('input');
		cInput.type = 'text';
		cInput.placeholder = 'أضف ملاحظة متابعة…';
		var cBtn = document.createElement('button');
		cBtn.type = 'button';
		cBtn.textContent = 'إرسال';
		cBtn.addEventListener('click', function(){
			var msg = cInput.value.trim();
			if(!msg) return;
			cBtn.disabled = true;
			apiFetch('/admin/weekly-tasks/comment', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: adminState.token, task_id: task.id, message: msg })
			}).then(function(){
				commentsBox.insertBefore(buildAdminCommentEl('الإدارة', msg, 'الآن'), cForm);
				cInput.value = '';
			}).catch(function(){}).then(function(){ cBtn.disabled = false; });
		});
		cForm.appendChild(cInput);
		cForm.appendChild(cBtn);
		commentsBox.appendChild(cForm);
		body.appendChild(commentsBox);

		top.appendChild(checkbox);
		top.appendChild(body);
		box.appendChild(top);
		return box;
	}

	function buildAdminCommentEl(author, message, date){
		var el = document.createElement('div');
		el.className = 'et-admin-comment';
		var b = document.createElement('b');
		b.textContent = author + ': ';
		el.appendChild(b);
		el.appendChild(document.createTextNode(message));
		var span = document.createElement('span');
		span.textContent = date;
		el.appendChild(span);
		return el;
	}

	/** يحمّل كل المهام/التحديثات اليومية المرسلة من الموظفين (مع فلترة اختيارية حسب موظف) لتبويب "المهام المرسلة" */
	/** يحمّل مستوى الأداء الشهري لكل الموظفين لتبويب "مستوى الأداء" بالإدارة */
	function loadAdminPerformance(){
		if(!adminPerfMonthInput.value){ adminPerfMonthInput.value = currentMonthValue(); adminPerfMonthInput.max = currentMonthValue(); }
		adminPerfLoading.hidden = false;
		adminPerfEmpty.hidden = true;
		adminPerfList.innerHTML = '';
		var parts = adminPerfMonthInput.value.split('-');
		var qs = 'token=' + encodeURIComponent(adminState.token) + '&year=' + parts[0] + '&month=' + parseInt(parts[1], 10);
		apiFetch('/admin/performance?' + qs).then(function(data){
			adminPerfLoading.hidden = true;
			var items = data.items || [];
			if(!items.length){ adminPerfEmpty.hidden = false; return; }
			items.forEach(function(perf){ adminPerfList.appendChild(buildPerformanceCard(perf, true)); });
		}).catch(function(){
			adminPerfLoading.hidden = true;
			adminPerfEmpty.hidden = false;
			adminPerfEmpty.textContent = 'تعذر تحميل بيانات الأداء.';
		});
	}
	adminPerfMonthInput.addEventListener('change', loadAdminPerformance);

	/* ---------- خريطة المشاريع المترابطة ("🗺️ المشاريع") ---------- */

	function showProjectsListView(){
		currentProjectId = null;
		adminProjectsListView.hidden = false;
		adminProjectDetailView.hidden = true;
	}

	function loadAdminProjects(){
		adminProjectsLoading.hidden = false;
		adminProjectsEmpty.hidden = true;
		adminProjectsList.innerHTML = '';
		apiFetch('/admin/projects?token=' + encodeURIComponent(adminState.token)).then(function(data){
			adminProjectsLoading.hidden = true;
			var projects = data.projects || [];
			if(!projects.length){ adminProjectsEmpty.hidden = false; return; }
			projects.forEach(function(p){ adminProjectsList.appendChild(buildProjectCard(p)); });
		}).catch(function(){
			adminProjectsLoading.hidden = true;
			adminProjectsEmpty.hidden = false;
			adminProjectsEmpty.textContent = 'تعذر تحميل المشاريع.';
		});
	}

	function buildProjectCard(p){
		var card = document.createElement('div');
		card.className = 'et-project-card';
		var title = document.createElement('div');
		title.className = 'et-project-card-title';
		title.textContent = p.title;
		card.appendChild(title);
		if(p.description){
			var desc = document.createElement('div');
			desc.className = 'et-project-card-desc';
			desc.textContent = p.description;
			card.appendChild(desc);
		}
		var meta = document.createElement('div');
		meta.className = 'et-project-card-meta';
		var stepsSpan = document.createElement('span');
		stepsSpan.textContent = '🔗 ' + p.tasks_count + ' مهمة (' + p.done_count + ' مكتملة)';
		meta.appendChild(stepsSpan);
		var pctSpan = document.createElement('span');
		pctSpan.textContent = p.progress_percent + '٪ إجمالي';
		meta.appendChild(pctSpan);
		card.appendChild(meta);
		card.addEventListener('click', function(){ openProjectDetail(p.id); });
		return card;
	}

	adminProjectNewSubmit.addEventListener('click', function(){
		var title = adminProjectNewTitle.value.trim();
		if(!title) return;
		adminProjectNewSubmit.disabled = true;
		apiFetch('/admin/projects/create', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: adminState.token, title: title })
		}).then(function(res){
			adminProjectNewTitle.value = '';
			loadAdminProjects();
			openProjectDetail(res.id);
		}).catch(function(){}).then(function(){ adminProjectNewSubmit.disabled = false; });
	});
	adminProjectNewTitle.addEventListener('keydown', function(e){ if(e.key === 'Enter'){ adminProjectNewSubmit.click(); } });

	function openProjectDetail(projectId){
		currentProjectId = projectId;
		adminProjectsListView.hidden = true;
		adminProjectDetailView.hidden = false;
		resetProjectTaskForm();
		adminProjectChain.innerHTML = 'جارِ التحميل…';
		apiFetch('/admin/projects/chain?token=' + encodeURIComponent(adminState.token) + '&project_id=' + projectId).then(function(data){
			adminProjectDetailTitle.textContent = data.project.title;
			adminProjectDetailDesc.textContent = data.project.description || '';
			adminProjectDetailDesc.hidden = !data.project.description;
			renderProjectChain(data.chain);
		}).catch(function(){
			adminProjectChain.textContent = 'تعذر تحميل المشروع.';
		});
		// نجهّز مهام الأسبوع الحالي لخانة "ربط مهمة موجودة" (بحث نصي بالعنوان)
		apiFetch('/admin/weekly-tasks?token=' + encodeURIComponent(adminState.token)).then(function(data){
			adminAllTasksCache = data.tasks || [];
		}).catch(function(){});
	}
	adminProjectBackBtn.addEventListener('click', showProjectsListView);

	function chainNodeBadgeLabel(state){
		if(state === 'done') return '✓ مكتملة';
		if(state === 'in_progress') return 'قيد التنفيذ';
		if(state === 'stuck') return '⚠ متوقفة';
		if(state === 'blocked') return 'معلّقة';
		return 'لم تبدأ';
	}

	function renderProjectChain(chain){
		adminProjectChain.innerHTML = '';
		if(!chain || !chain.length){
			adminProjectChain.innerHTML = '<div class="et-empty">لا توجد مهام مربوطة بهذا المشروع بعد. اربط مهمة من الأسفل.</div>';
			return;
		}
		chain.forEach(function(node, idx){
			var el = document.createElement('div');
			el.className = 'et-chain-node et-chain-node--' + node.node_state;

			var top = document.createElement('div');
			top.className = 'et-chain-node-top';
			var titleEl = document.createElement('div');
			titleEl.className = 'et-chain-node-title';
			titleEl.textContent = (idx + 1) + '. ' + node.title;
			var badge = document.createElement('span');
			badge.className = 'et-chain-node-badge et-chain-node-badge--' + node.node_state;
			badge.textContent = chainNodeBadgeLabel(node.node_state);
			top.appendChild(titleEl);
			top.appendChild(badge);
			el.appendChild(top);

			var metaEl = document.createElement('div');
			metaEl.className = 'et-chain-node-meta';
			var names = (node.members && node.members.length) ? node.members.map(function(m){ return m.name + ' ' + m.progress_percent + '٪'; }).join(' · ') : node.employee_name;
			metaEl.textContent = '👤 ' + names + ' · ' + node.progress_percent + '٪ إجمالي';
			el.appendChild(metaEl);

			if(node.node_reason){
				var reasonEl = document.createElement('div');
				reasonEl.className = 'et-chain-node-reason';
				reasonEl.textContent = node.node_state === 'stuck' ? ('⚠ ' + node.node_reason) : node.node_reason;
				el.appendChild(reasonEl);
			}

			var unlinkBtn = document.createElement('button');
			unlinkBtn.type = 'button';
			unlinkBtn.className = 'et-chain-unlink';
			unlinkBtn.textContent = 'فصل عن المشروع';
			unlinkBtn.addEventListener('click', function(){
				if(!confirm('فصل "' + node.title + '" عن هذا المشروع؟')) return;
				apiFetch('/admin/projects/unlink-task', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ token: adminState.token, task_id: node.id })
				}).then(function(res){
					renderProjectChain(res.chain);
					loadAdminProjects();
				}).catch(function(){});
			});
			el.appendChild(unlinkBtn);

			adminProjectChain.appendChild(el);

			if(idx < chain.length - 1){
				var arrow = document.createElement('div');
				arrow.className = 'et-chain-arrow';
				arrow.textContent = '↓';
				adminProjectChain.appendChild(arrow);
			}
		});
	}

	function setupTaskAutocomplete(inputEl, hiddenEl, resultsEl){
		inputEl.addEventListener('input', function(){
			var q = inputEl.value.trim();
			hiddenEl.value = '';
			resultsEl.innerHTML = '';
			if(!q) return;
			var matches = adminAllTasksCache.filter(function(t){
				return t.title.indexOf(q) !== -1;
			}).slice(0, 8);
			matches.forEach(function(t){
				var li = document.createElement('li');
				li.innerHTML = '<span>' + t.title + '</span><span class="dept">' + (t.employee_name || '') + '</span>';
				li.addEventListener('mousedown', function(e2){
					e2.preventDefault();
					inputEl.value = t.title;
					hiddenEl.value = t.id;
					resultsEl.innerHTML = '';
				});
				resultsEl.appendChild(li);
			});
		});
		inputEl.addEventListener('blur', function(){
			setTimeout(function(){ resultsEl.innerHTML = ''; }, 150);
		});
	}
	setupTaskAutocomplete(adminProjectLinkTaskInput, adminProjectLinkTaskId, adminProjectLinkTaskResults);

	adminProjectLinkSubmit.addEventListener('click', function(){
		if(!currentProjectId || !adminProjectLinkTaskId.value){ adminProjectLinkTaskInput.focus(); return; }
		adminProjectLinkSubmit.disabled = true;
		apiFetch('/admin/projects/link-task', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				token: adminState.token,
				project_id: currentProjectId,
				task_id: adminProjectLinkTaskId.value,
				sequence_order: adminProjectLinkOrder.value || ''
			})
		}).then(function(res){
			renderProjectChain(res.chain);
			adminProjectLinkTaskInput.value = ''; adminProjectLinkTaskId.value = ''; adminProjectLinkOrder.value = '';
			loadAdminProjects();
		}).catch(function(){}).then(function(){ adminProjectLinkSubmit.disabled = false; });
	});

	/** "إنشاء مهمة مشتركة لهذا المشروع": صف واحد لكل موظف مشارك (بحث بالاسم + نص "المطلوب منه" الخاص
	 *  به)، الصف الأول (الموظف الأساسي) دائم ولا يُحذف، وأي صف إضافي يُضاف عبر زر "+ إضافة موظف مشارك"
	 *  ويحمل زر حذف خاصًا به. عند الإرسال تُنشأ مهمة واحدة بنفس العنوان تُشارك بين كل من اختير. */
	function buildProjectTaskMemberRow(label, removable){
		var row = document.createElement('div');
		row.className = 'et-project-task-member-row';
		row.style.cssText = 'margin-bottom:10px;padding:10px;border:1px solid var(--et-line);border-radius:8px;';

		var lbl = document.createElement('label');
		lbl.className = 'et-label';
		lbl.style.marginTop = '0';
		lbl.textContent = label;
		row.appendChild(lbl);

		var searchWrap = document.createElement('div');
		searchWrap.style.position = 'relative';
		var input = document.createElement('input');
		input.type = 'text'; input.className = 'et-select et-search-input'; input.placeholder = 'اكتب اسم الموظف…'; input.autocomplete = 'off';
		var hidden = document.createElement('input');
		hidden.type = 'hidden';
		var results = document.createElement('ul');
		results.className = 'et-search-results';
		searchWrap.appendChild(input); searchWrap.appendChild(hidden); searchWrap.appendChild(results);
		row.appendChild(searchWrap);

		var roleInput = document.createElement('input');
		roleInput.type = 'text'; roleInput.className = 'et-select'; roleInput.style.marginTop = '6px';
		roleInput.placeholder = 'المطلوب منه بهذه المهمة تحديدًا (اختياري)';
		row.appendChild(roleInput);

		if(removable){
			var removeBtn = document.createElement('button');
			removeBtn.type = 'button'; removeBtn.className = 'et-view-toggle-btn'; removeBtn.style.marginTop = '6px';
			removeBtn.textContent = '✕ إزالة هذا الموظف';
			removeBtn.addEventListener('click', function(){ row.remove(); });
			row.appendChild(removeBtn);
		}

		setupEmployeeAutocomplete(input, hidden, results);
		row._etEmployeeHidden = hidden;
		row._etRoleInput = roleInput;
		return row;
	}

	function resetProjectTaskForm(){
		adminProjectTaskTitle.value = '';
		adminProjectTaskDay.value = '';
		adminProjectTaskPriority.value = 'medium';
		adminProjectTaskDue.value = '';
		adminProjectTaskMembers.innerHTML = '';
		adminProjectTaskMembers.appendChild(buildProjectTaskMemberRow('الموظف الأول', false));
		adminProjectTaskMsg.hidden = true;
	}
	adminProjectTaskAddMember.addEventListener('click', function(){
		var count = adminProjectTaskMembers.children.length;
		adminProjectTaskMembers.appendChild(buildProjectTaskMemberRow('الموظف ' + (count + 1), true));
	});

	adminProjectTaskSubmit.addEventListener('click', function(){
		adminProjectTaskMsg.hidden = true;
		var title = adminProjectTaskTitle.value.trim();
		if(!title){ adminProjectTaskMsg.hidden = false; adminProjectTaskMsg.className = 'et-inline-msg et-inline-msg--error'; adminProjectTaskMsg.textContent = 'الرجاء كتابة عنوان المهمة.'; return; }
		if(!currentProjectId) return;

		var members = [];
		Array.prototype.forEach.call(adminProjectTaskMembers.children, function(row){
			var empId = row._etEmployeeHidden ? row._etEmployeeHidden.value : '';
			if(!empId) return;
			members.push({ employee_id: empId, role_label: row._etRoleInput ? row._etRoleInput.value : '' });
		});
		if(!members.length){ adminProjectTaskMsg.hidden = false; adminProjectTaskMsg.className = 'et-inline-msg et-inline-msg--error'; adminProjectTaskMsg.textContent = 'اختر موظفًا واحدًا على الأقل من القائمة.'; return; }

		adminProjectTaskSubmit.disabled = true;
		apiFetch('/admin/projects/create-task', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				token: adminState.token,
				project_id: currentProjectId,
				title: title,
				task_day: adminProjectTaskDay.value,
				priority: adminProjectTaskPriority.value,
				due_date: adminProjectTaskDue.value,
				members: members
			})
		}).then(function(res){
			renderProjectChain(res.chain);
			resetProjectTaskForm();
			loadAdminProjects();
			toast('تم إنشاء المهمة المشتركة وتوزيعها على الموظفين المختارين.');
		}).catch(function(err){
			adminProjectTaskMsg.hidden = false;
			adminProjectTaskMsg.className = 'et-inline-msg et-inline-msg--error';
			adminProjectTaskMsg.textContent = typeof err === 'string' ? err : 'تعذر إنشاء المهمة، حاول مجددًا.';
		}).then(function(){ adminProjectTaskSubmit.disabled = false; });
	});
	resetProjectTaskForm();

	function loadAdminSentUpdates(){
		adminSentLoading.hidden = false;
		adminSentEmpty.hidden = true;
		adminSentList.innerHTML = '';
		var qs = 'token=' + encodeURIComponent(adminState.token);
		if(adminSentFilterEmployee.value) qs += '&employee_id=' + encodeURIComponent(adminSentFilterEmployee.value);
		apiFetch('/admin/updates?' + qs).then(function(data){
			adminSentLoading.hidden = true;
			adminSentLoaded = true;
			var updates = data.updates || [];
			if(!updates.length){ adminSentEmpty.hidden = false; return; }
			renderAdminSentUpdates(updates);
		}).catch(function(err){
			adminSentLoading.hidden = true;
			adminSentEmpty.hidden = false;
			adminSentEmpty.textContent = typeof err === 'string' ? err : 'تعذر تحميل المهام المرسلة.';
		});
	}

	function renderAdminSentUpdates(updates){
		adminSentList.innerHTML = '';
		var groups = {}, order = [];
		updates.forEach(function(u){
			if(!groups[u.employee_name]){ groups[u.employee_name] = []; order.push(u.employee_name); }
			groups[u.employee_name].push(u);
		});
		order.forEach(function(name){
			var heading = document.createElement('div');
			heading.className = 'et-admin-emp-heading';
			heading.textContent = name;
			adminSentList.appendChild(heading);
			groups[name].forEach(function(u){ adminSentList.appendChild(buildAdminSentCard(u)); });
		});
	}

	function buildAdminSentCard(u){
		var box = document.createElement('div');
		box.className = 'et-admin-task';

		var title = document.createElement('div');
		title.className = 'et-admin-task-title';
		title.textContent = 'تحديث يوم ' + u.update_date + (u.has_problem ? ' ⚠️' : '');
		box.appendChild(title);

		var meta = document.createElement('div');
		meta.className = 'et-admin-task-meta';
		var dateSpan = document.createElement('span');
		dateSpan.textContent = '🕒 ' + u.created_at;
		meta.appendChild(dateSpan);
		box.appendChild(meta);

		if(u.achievements){
			var ach = document.createElement('div');
			ach.className = 'et-task-desc';
			ach.textContent = '📌 ' + u.achievements;
			box.appendChild(ach);
		}
		if(u.current_tasks){
			var cur = document.createElement('div');
			cur.className = 'et-task-desc';
			cur.textContent = '🗂️ ' + u.current_tasks;
			box.appendChild(cur);
		}
		if(u.has_problem && u.problem_description){
			var prob = document.createElement('div');
			prob.className = 'et-task-desc';
			prob.textContent = '⚠️ ' + u.problem_description;
			box.appendChild(prob);
		}
		if(u.assistance_required && u.assistance_description){
			var help = document.createElement('div');
			help.className = 'et-task-desc';
			help.textContent = '🆘 ' + u.assistance_description;
			box.appendChild(help);
		}

		// المرفقات: كانت لا تصل عبر بريد الإدارة، فهذا العرض هو المصدر الموثوق لرؤيتها والوصول إليها
		if(u.attachments && u.attachments.length){
			var attWrap = document.createElement('div');
			attWrap.className = 'et-task-desc';
			attWrap.textContent = '📎 المرفقات: ';
			u.attachments.forEach(function(a, i){
				var link = document.createElement('a');
				link.href = a.url; link.target = '_blank'; link.rel = 'noopener';
				link.textContent = a.name;
				link.style.marginLeft = '6px';
				attWrap.appendChild(link);
				if(i < u.attachments.length - 1) attWrap.appendChild(document.createTextNode('، '));
			});
			box.appendChild(attWrap);
		}

		var commentsBox = document.createElement('div');
		commentsBox.className = 'et-admin-comments';
		(u.comments || []).forEach(function(c){ commentsBox.appendChild(buildAdminCommentEl(c.author, c.message, c.date)); });

		var cForm = document.createElement('div');
		cForm.className = 'et-admin-comment-form';
		var cInput = document.createElement('input');
		cInput.type = 'text';
		cInput.placeholder = 'أضف تعليقًا يصل للموظف…';
		var cBtn = document.createElement('button');
		cBtn.type = 'button';
		cBtn.textContent = 'إرسال';
		cBtn.addEventListener('click', function(){
			var msg = cInput.value.trim();
			if(!msg) return;
			cBtn.disabled = true;
			apiFetch('/admin/updates/comment', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ token: adminState.token, update_id: u.id, message: msg })
			}).then(function(){
				commentsBox.insertBefore(buildAdminCommentEl('الإدارة', msg, 'الآن'), cForm);
				cInput.value = '';
			}).catch(function(){}).then(function(){ cBtn.disabled = false; });
		});
		cForm.appendChild(cInput);
		cForm.appendChild(cBtn);
		commentsBox.appendChild(cForm);
		box.appendChild(commentsBox);

		return box;
	}

	function addAdminTaskRow(){
		var row = document.createElement('div');
		row.className = 'et-admin-add-row';

		var input = document.createElement('input');
		input.type = 'text';
		input.placeholder = 'نص المهمة';

		var daySelect = document.createElement('select');
		ADMIN_DAY_OPTS.forEach(function(o){
			var opt = document.createElement('option');
			opt.value = o[0]; opt.textContent = o[1];
			daySelect.appendChild(opt);
		});

		var prioritySelect = document.createElement('select');
		ADMIN_PRIORITY_OPTS.forEach(function(o){
			var opt = document.createElement('option');
			opt.value = o[0]; opt.textContent = o[1];
			if(o[0] === 'medium') opt.selected = true;
			prioritySelect.appendChild(opt);
		});

		var dueDateInput = document.createElement('input');
		dueDateInput.type = 'date';
		dueDateInput.className = 'et-admin-add-due';
		dueDateInput.title = 'تاريخ الاستحقاق (اختياري)';

		var removeBtn = document.createElement('button');
		removeBtn.type = 'button';
		removeBtn.className = 'et-remove-row';
		removeBtn.textContent = '✕';
		removeBtn.addEventListener('click', function(){
			if(adminAddRows.children.length > 1){ row.remove(); }
		});

		row.appendChild(input);
		row.appendChild(daySelect);
		row.appendChild(prioritySelect);
		row.appendChild(dueDateInput);
		row.appendChild(removeBtn);
		adminAddRows.appendChild(row);
	}
	adminAddRowBtn.addEventListener('click', addAdminTaskRow);

	function showAdminAddMsg(type, text){
		adminAddMsg.hidden = false;
		adminAddMsg.className = 'et-inline-msg et-inline-msg--' + type;
		adminAddMsg.textContent = text;
	}

	adminAddSubmit.addEventListener('click', function(){
		var employeeId = adminAddEmployee.value;
		var week = adminAddWeek.value;
		if(!employeeId){ showAdminAddMsg('error', 'الرجاء اختيار موظف.'); return; }
		if(!week){ showAdminAddMsg('error', 'الرجاء تحديد بداية الأسبوع.'); return; }

		var items = [];
		adminAddRows.querySelectorAll('.et-admin-add-row').forEach(function(row){
			var title = row.querySelector('input[type=text]').value.trim();
			if(!title) return;
			var selects = row.querySelectorAll('select');
			var due = row.querySelector('.et-admin-add-due');
			items.push({ title: title, task_day: selects[0].value, priority: selects[1].value, due_date: due ? due.value : '' });
		});
		if(!items.length){ showAdminAddMsg('error', 'الرجاء كتابة مهمة واحدة على الأقل.'); return; }

		adminAddMsg.hidden = true;
		adminAddSubmit.disabled = true;
		adminAddSubmit.textContent = 'جارِ الإضافة…';

		apiFetch('/admin/weekly-tasks/create', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				token: adminState.token,
				employee_id: employeeId,
				week_start_date: week,
				tasks: items,
				notify_employee: adminAddNotify.checked ? '1' : '0'
			})
		}).then(function(data){
			var msg = 'تمت إضافة ' + data.created + ' مهمة بنجاح.';
			if(adminAddNotify.checked){ msg += data.email_sent ? ' وتم إرسال بريد الإشعار للموظف.' : ' لكن تعذر إرسال بريد الإشعار.'; }
			showAdminAddMsg('info', msg);
			adminAddRows.innerHTML = '';
			addAdminTaskRow();
			adminAddEmployeeInput.value = '';
			adminAddEmployee.value = '';
			loadAdminTasks();
		}).catch(function(err){
			showAdminAddMsg('error', typeof err === 'string' ? err : 'تعذر إضافة المهام، حاول مجددًا.');
		}).then(function(){
			adminAddSubmit.disabled = false;
			adminAddSubmit.textContent = 'إضافة المهام';
		});
	});

	form.querySelectorAll('input[name="has_problem"]').forEach(function(radio){
		radio.addEventListener('change', function(){
			document.getElementById('et-problem-fields').hidden = (this.value !== '1');
		});
	});
	form.querySelectorAll('input[name="assistance_required"]').forEach(function(radio){
		radio.addEventListener('change', function(){
			document.getElementById('et-assistance-field').hidden = (this.value !== '1');
		});
	});

	var fileInputEl = document.getElementById('et-file-input');
	var fileListEl = document.getElementById('et-file-list');

	/** مفتاح تفرّد بسيط للملف (اسم + حجم + تاريخ تعديل) لتفادي تكرار نفس الملف مرتين لو اختير بالخطأ مرة ثانية */
	function fileKey(f){ return f.name + '|' + f.size + '|' + (f.lastModified || 0); }

	function renderFileList(){
		fileListEl.innerHTML = '';
		state.selectedFiles.forEach(function(f, idx){
			var chip = document.createElement('div');
			chip.className = 'et-file-chip';
			var nameEl = document.createElement('span');
			nameEl.textContent = f.name;
			var removeBtn = document.createElement('button');
			removeBtn.type = 'button';
			removeBtn.title = 'إزالة هذا الملف';
			removeBtn.textContent = '✕';
			removeBtn.addEventListener('click', function(){
				state.selectedFiles.splice(idx, 1);
				renderFileList();
			});
			chip.appendChild(nameEl);
			chip.appendChild(removeBtn);
			fileListEl.appendChild(chip);
		});
	}

	/** كل اختيار جديد يُضاف لقائمتنا الخاصة (state.selectedFiles) بدل استبدالها — لأن حقل type=file نفسه
	 *  يستبدل ملفاته المختارة بالكامل مع كل ضغطة "اختيار ملفات"، وهذا بالضبط ما كان يجعل الموظف يقدر
	 *  يضيف ملفًا واحدًا فقط: كل ضغطة ثانية على الزر كانت تمحو اختيار الملف الأول تلقائيًا. */
	fileInputEl.addEventListener('change', function(){
		var existingKeys = state.selectedFiles.map(fileKey);
		Array.prototype.forEach.call(this.files, function(f){
			var key = fileKey(f);
			if(existingKeys.indexOf(key) === -1){ state.selectedFiles.push(f); existingKeys.push(key); }
		});
		fileInputEl.value = ''; // نُفرغ الحقل حتى تفتح ضغطة "اختيار ملفات" التالية حوارًا نظيفًا وتُضاف نتيجتها فوق القائمة
		renderFileList();
	});

	form.addEventListener('submit', function(e){
		e.preventDefault();
		formError.hidden = true;

		if(!state.token){
			formError.hidden = false;
			formError.textContent = 'الرجاء اختيار اسمك أولًا.';
			return;
		}

		var fd = new FormData(form);
		fd.append('token', state.token);
		state.selectedFiles.forEach(function(f){ fd.append('attachments[]', f, f.name); });

		submitBtn.disabled = true;
		submitBtn.textContent = 'جارِ الإرسال…';

		apiFetch('/submit', { method: 'POST', body: fd }).then(function(){
			state.selectedFiles = [];
			renderFileList();
			showView('success');
		}).catch(function(err){
			formError.hidden = false;
			formError.textContent = typeof err === 'string' ? err : 'تعذر إرسال التحديث، حاول مجددًا.';
		}).finally(function(){
			submitBtn.disabled = false;
			submitBtn.textContent = 'إرسال التحديث';
		});
	});
})();
JS;
	}
}

/* =========================================================================
   10) ET_Admin — لوحة تحكم الإدارة داخل WordPress
   ========================================================================= */
class ET_Admin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	/** اسم الكوكي التي تثبت اجتياز رمز دخول لوحة ووردبريس (منفصلة عن جلسة تبويب الإدارة بصفحة الموظفين) */
	const PIN_COOKIE = 'et_wp_admin_pin';

	private function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_head', array( $this, 'print_admin_css' ) );
		add_action( 'admin_init', array( $this, 'handle_export' ) );
		// يُعالَج طلب رمز الدخول هنا (قبل أي إخراج HTML) حتى تتمكن setcookie() من العمل بلا أخطاء.
		add_action( 'admin_init', array( $this, 'maybe_verify_admin_pin' ) );
	}

	/** صفحات هذا البلجن فقط (ماعدا "الإعدادات" عمدًا، حتى لا تُقفل الإدارة عن نفسها لو نسيت الرمز أو أخطأت فيه) */
	private function is_gated_page( $page ) {
		if ( $page === 'et-settings' ) return false;
		return $page === 'employee-tracker' || strpos( (string) $page, 'et-' ) === 0;
	}

	/** هل الرمز السري مفعّل من الإعدادات أصلًا؟ لو تركته الإدارة فارغًا يبقى الوصول كما كان دائمًا (تسجيل دخول ووردبريس فقط) */
	private function admin_pin_enabled() {
		$settings = ET_Settings::get();
		return trim( (string) ( $settings['admin_access_code'] ?? '' ) ) !== '';
	}

	/** هل اجتازت هذه الجلسة رمز الدخول (بنفس آلية جلسة تبويب الإدارة بصفحة الموظفين، عبر كوكي بدل sessionStorage) */
	private function admin_pin_ok() {
		if ( ! $this->admin_pin_enabled() ) return true;
		$token = isset( $_COOKIE[ self::PIN_COOKIE ] ) ? (string) wp_unslash( $_COOKIE[ self::PIN_COOKIE ] ) : '';
		return ! is_wp_error( ET_Security::verify_admin_session_token( $token ) );
	}

	/** يعالج نموذج إدخال الرمز السري (POST) قبل أي إخراج HTML — يضبط كوكي عند النجاح ثم يعيد التوجيه لنفس الصفحة */
	public function maybe_verify_admin_pin() {
		if ( empty( $_GET['page'] ) || ! $this->is_gated_page( wp_unslash( $_GET['page'] ) ) ) return;
		if ( ! current_user_can( 'manage_options' ) ) return;
		if ( ! $this->admin_pin_enabled() || $this->admin_pin_ok() ) return;
		if ( empty( $_POST['et_wp_pin_submit'] ) ) return;

		check_admin_referer( 'et_wp_pin_gate', 'et_wp_pin_nonce' );

		$settings = ET_Settings::get();
		$real     = (string) ( $settings['admin_access_code'] ?? '' );
		$entered  = (string) wp_unslash( $_POST['et_admin_pin'] ?? '' );

		$redirect = remove_query_arg( 'et_pin_error' );
		if ( $entered !== '' && hash_equals( $real, $entered ) ) {
			$token = ET_Security::issue_admin_session_token();
			setcookie( self::PIN_COOKIE, $token, time() + 12 * HOUR_IN_SECONDS, defined( 'COOKIEPATH' ) ? COOKIEPATH : '/', defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '', is_ssl(), true );
		} else {
			$redirect = add_query_arg( 'et_pin_error', '1', $redirect );
		}
		wp_safe_redirect( $redirect );
		exit;
	}

	/** بطاقة إدخال الرمز السري — نفس فكرة "🔐 دخول الإدارة" بصفحة الموظفين، لكن كخطوة إضافية فوق تسجيل دخول ووردبريس */
	private function render_admin_pin_gate() {
		echo '<div class="wrap et-wrap"><div class="et-panel" style="max-width:420px;margin:60px auto;text-align:center;">';
		echo '<h1 class="et-h1">🔐 رمز دخول لوحة المتابعة</h1>';
		echo '<p class="et-sub">هذه اللوحة محمية برمز دخول إضافي حدّدته الإدارة، أدخله للمتابعة (نفس رمز تبويب الإدارة بصفحة الموظفين).</p>';
		if ( ! empty( $_GET['et_pin_error'] ) ) {
			echo '<p style="color:#D6483F;font-size:13px;font-weight:700;">الرمز غير صحيح، حاول مجددًا.</p>';
		}
		echo '<form method="post">';
		wp_nonce_field( 'et_wp_pin_gate', 'et_wp_pin_nonce' );
		echo '<input type="password" name="et_admin_pin" autocomplete="off" style="width:100%;padding:10px 12px;border:1px solid #E4E7EC;border-radius:8px;margin-bottom:12px;font-size:14px;" placeholder="الرمز السري" autofocus>';
		echo '<input type="hidden" name="et_wp_pin_submit" value="1">';
		echo '<button type="submit" class="button button-primary" style="width:100%;">دخول</button>';
		echo '</form></div></div>';
	}

	/** يلتقط طلب تصدير Excel/CSV قبل أي إخراج HTML وينهي التنفيذ مباشرة */
	public function handle_export() {
		if ( empty( $_GET['page'] ) || $_GET['page'] !== 'et-reports' ) return;
		if ( empty( $_GET['et_export'] ) || ! in_array( $_GET['et_export'], array( 'updates', 'problems', 'weekly_task_report' ), true ) ) return;
		if ( ! current_user_can( 'manage_options' ) ) return;

		check_admin_referer( 'et_export_' . $_GET['et_export'] );

		if ( $_GET['et_export'] === 'weekly_task_report' ) {
			$date_from = sanitize_text_field( $_GET['report_date_from'] ?? '' );
			$date_to   = sanitize_text_field( $_GET['report_date_to'] ?? '' );
			if ( empty( $date_from ) ) $date_from = ET_WeeklyTasks::current_week_start();
			if ( empty( $date_to ) )   $date_to   = $date_from;
			$employee_id = isset( $_GET['report_employee_id'] ) ? (int) $_GET['report_employee_id'] : 0;
			ET_Export::weekly_task_report_csv( $date_from, $date_to, $employee_id );
			return;
		}

		$args = array(
			'employee_id'   => isset( $_GET['employee_id'] ) ? (int) $_GET['employee_id'] : 0,
			'department_id' => isset( $_GET['department_id'] ) ? (int) $_GET['department_id'] : 0,
			'date_from'     => isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : '',
			'date_to'       => isset( $_GET['date_to'] ) ? sanitize_text_field( $_GET['date_to'] ) : '',
		);

		if ( $_GET['et_export'] === 'updates' ) {
			ET_Export::updates_csv( $args );
		} else {
			ET_Export::problems_csv( $args );
		}
	}

	public function register_menu() {
		add_menu_page( 'متابعة', 'متابعة', 'manage_options', 'employee-tracker', array( $this, 'page_dashboard' ), 'dashicons-clipboard', 26 );
		add_submenu_page( 'employee-tracker', 'لوحة المتابعة', 'لوحة المتابعة', 'manage_options', 'employee-tracker', array( $this, 'page_dashboard' ) );
		add_submenu_page( 'employee-tracker', 'التحديثات اليومية', 'التحديثات اليومية', 'manage_options', 'et-updates', array( $this, 'page_updates' ) );
		add_submenu_page( 'employee-tracker', 'المشاكل', 'المشاكل', 'manage_options', 'et-problems', array( $this, 'page_problems' ) );
		add_submenu_page( 'employee-tracker', 'الموظفون', 'الموظفون', 'manage_options', 'et-employees', array( $this, 'page_employees' ) );
		add_submenu_page( 'employee-tracker', 'الأقسام', 'الأقسام', 'manage_options', 'et-departments', array( $this, 'page_departments' ) );
		add_submenu_page( 'employee-tracker', 'المهام الأسبوعية', 'المهام الأسبوعية', 'manage_options', 'et-weekly-tasks', array( $this, 'page_weekly_tasks' ) );
		add_submenu_page( 'employee-tracker', 'التقارير', 'التقارير', 'manage_options', 'et-reports', array( $this, 'page_reports' ) );
		add_submenu_page( 'employee-tracker', 'الإعدادات', 'الإعدادات', 'manage_options', 'et-settings', array( $this, 'page_settings' ) );
	}

	private function guard() {
		if ( ! ET_Security::current_user_can_manage() ) {
			wp_die( __( 'ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'employee-tracker' ) );
		}
		$page = isset( $_GET['page'] ) ? wp_unslash( $_GET['page'] ) : '';
		if ( $this->is_gated_page( $page ) && ! $this->admin_pin_ok() ) {
			$this->render_admin_pin_gate();
			exit;
		}
	}

	/* ---------------------------------------------------------------
	   أدوات مساعدة للعرض
	--------------------------------------------------------------- */
	private function badge_priority( $priority ) {
		$colors = array( 'low' => '#6B7684', 'medium' => '#4E42B8', 'high' => '#E2A93B', 'critical' => '#D6483F' );
		$color = $colors[ $priority ] ?? '#6B7684';
		return '<span class="et-pill" style="background:' . esc_attr( $color ) . '1A;color:' . esc_attr( $color ) . ';border-color:' . esc_attr( $color ) . '40;">' . esc_html( ET_Problems::priority_label( $priority ) ) . '</span>';
	}

	private function badge_task_priority( $priority ) {
		$colors = array( 'low' => '#6B7684', 'medium' => '#4E42B8', 'high' => '#E2A93B', 'critical' => '#D6483F' );
		$color  = $colors[ $priority ] ?? '#6B7684';
		return '<span class="et-pill" style="background:' . esc_attr( $color ) . '1A;color:' . esc_attr( $color ) . ';border-color:' . esc_attr( $color ) . '40;">' . esc_html( ET_WeeklyTasks::priority_label( $priority ) ) . '</span>';
	}

	private function badge_status( $status ) {
		$colors = array( 'new' => '#4E42B8', 'in_progress' => '#6488C9', 'waiting_action' => '#E2A93B', 'resolved' => '#1F9D7C', 'closed' => '#6B7684' );
		$color = $colors[ $status ] ?? '#6B7684';
		return '<span class="et-pill" style="background:' . esc_attr( $color ) . '1A;color:' . esc_attr( $color ) . ';border-color:' . esc_attr( $color ) . '40;">' . esc_html( ET_Problems::status_label( $status ) ) . '</span>';
	}

	private function pagination( $current_page, $total_pages, $base_url ) {
		if ( $total_pages <= 1 ) return;
		echo '<div class="et-pagination">';
		for ( $i = 1; $i <= $total_pages; $i++ ) {
			$url = add_query_arg( 'paged', $i, $base_url );
			$class = ( $i === $current_page ) ? 'et-page-link et-page-link--active' : 'et-page-link';
			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . intval( $i ) . '</a>';
		}
		echo '</div>';
	}

	private function cards( $items ) {
		echo '<div class="et-cards">';
		foreach ( $items as $item ) {
			echo '<div class="et-card-stat">';
			echo '<div class="et-card-stat__value" style="color:' . esc_attr( $item['color'] ?? '#3C3191' ) . '">' . esc_html( $item['value'] ) . '</div>';
			echo '<div class="et-card-stat__label">' . esc_html( $item['label'] ) . '</div>';
			echo '</div>';
		}
		echo '</div>';
	}

	public function print_admin_css() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || strpos( $screen->id, 'employee-tracker' ) === false && strpos( $screen->id, '_et-' ) === false && strpos( $screen->id, 'page_et-' ) === false ) {
			return;
		}
		?>
		<style>
		.et-wrap{direction:rtl;font-family:'Tajawal','Cairo',-apple-system,system-ui,sans-serif;max-width:1200px;}
		.et-wrap h1.et-h1{font-family:'Cairo',sans-serif;font-weight:700;color:#3C3191;font-size:22px;margin:18px 0 6px;}
		.et-wrap .et-sub{color:#6B7684;font-size:13px;margin-bottom:18px;}
		.et-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin:16px 0 22px;}
		.et-card-stat{background:var(--et-surface);border:1px solid #E4E7EC;border-radius:12px;padding:16px;text-align:center;box-shadow:0 1px 2px rgba(60,49,145,.04);}
		.et-card-stat__value{font-family:'Cairo',sans-serif;font-weight:700;font-size:26px;}
		.et-card-stat__label{color:#6B7684;font-size:12px;margin-top:4px;}
		.et-panel{background:var(--et-surface);border:1px solid #E4E7EC;border-radius:14px;padding:20px;margin-bottom:20px;}
		.et-panel h2{font-family:'Cairo',sans-serif;font-size:16px;font-weight:700;color:#3C3191;margin:0 0 14px;}
		.et-progress{background:#EEF0F3;border-radius:999px;height:10px;overflow:hidden;margin:8px 0 4px;}
		.et-progress__bar{background:linear-gradient(90deg,#3C3191,#6488C9);height:100%;border-radius:999px;}
		.et-table{width:100%;border-collapse:collapse;font-size:13px;}
		.et-table th{text-align:right;background:#F5F6F8;padding:10px 12px;font-family:'Cairo',sans-serif;font-weight:700;color:#3C3191;border-bottom:1px solid #E4E7EC;}
		.et-table td{padding:10px 12px;border-bottom:1px solid #F0F1F3;vertical-align:top;}
		.et-table tr:hover td{background:#FAFBFC;}
		.et-pill{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;border:1px solid;white-space:nowrap;}
		.et-filters{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:end;}
		.et-filters label{display:block;font-size:11px;color:#6B7684;margin-bottom:4px;}
		.et-filters input[type=text],.et-filters input[type=date],.et-filters select{padding:7px 10px;border:1px solid #E4E7EC;border-radius:8px;font-size:13px;min-width:140px;}
		.et-filters .button{height:34px;}
		.et-pagination{display:flex;gap:6px;margin-top:14px;}
		.et-page-link{padding:5px 11px;border:1px solid #E4E7EC;border-radius:8px;text-decoration:none;font-size:12px;color:#3C3191;}
		.et-page-link--active{background:#3C3191;color:#fff;border-color:#3C3191;}
		.et-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
		.et-form-grid .full{grid-column:1/-1;}
		.et-form-grid label{display:block;font-size:12px;font-weight:700;color:#3C3191;margin-bottom:5px;font-family:'Cairo',sans-serif;}
		.et-form-grid input[type=text],.et-form-grid input[type=email],.et-form-grid input[type=number],.et-form-grid select,.et-form-grid textarea{width:100%;padding:8px 10px;border:1px solid #E4E7EC;border-radius:8px;font-size:13px;}
		.et-toggle-form{display:none;}
		.et-toggle-form.et-open{display:block;}
		.et-empty{color:#6B7684;font-size:13px;padding:30px;text-align:center;}
		.et-back-link{display:inline-block;margin-bottom:12px;font-size:13px;color:#3C3191;text-decoration:none;}
		.et-detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px;}
		.et-detail-item label{display:block;font-size:11px;color:#6B7684;margin-bottom:3px;}
		.et-detail-item div.val{font-size:13px;color:#1B2532;background:#F5F6F8;padding:10px 12px;border-radius:8px;white-space:pre-wrap;min-height:20px;}
		.et-timeline{border-right:2px solid #E4E7EC;padding-right:16px;margin-right:6px;}
		.et-timeline-item{position:relative;padding-bottom:16px;}
		.et-timeline-item::before{content:"";position:absolute;right:-21px;top:3px;width:9px;height:9px;border-radius:50%;background:#3C3191;}
		.et-timeline-item .meta{font-size:11px;color:#6B7684;margin-bottom:2px;}
		.et-timeline-item .notes{font-size:13px;color:#1B2532;}
		.et-warn{background:#FDF3E7;border:1px solid #E2A93B60;color:#8a6114;padding:10px 14px;border-radius:8px;font-size:12px;}
		.et-task-row{display:flex;gap:8px;align-items:center;margin-bottom:8px;flex-wrap:wrap;}
		.et-task-row input[type=text]{flex:1;min-width:220px;padding:8px 10px;border:1px solid #E4E7EC;border-radius:8px;font-size:13px;}
		.et-task-row select{padding:8px 10px;border:1px solid #E4E7EC;border-radius:8px;font-size:13px;}
		</style>
		<?php
	}
	/* ---------------------------------------------------------------
	   لوحة المتابعة (Dashboard)
	--------------------------------------------------------------- */
	public function page_dashboard() {
		$this->guard();

		$active_employees = ET_Employees::count_active();
		$submitted_today  = ET_Updates::count_today();
		$updates_today    = ET_Updates::count_updates_today();
		$not_submitted    = max( 0, $active_employees - $submitted_today );
		$open_problems    = ET_Problems::count_open();
		$critical_open    = ET_Problems::count_critical_open();
		$compliance       = $active_employees > 0 ? round( ( $submitted_today / $active_employees ) * 100 ) : 0;

		echo '<div class="wrap et-wrap">';
		echo '<h1 class="et-h1">لوحة متابعة العمل</h1>';
		echo '<p class="et-sub">نظرة سريعة على أداء اليوم داخل المؤسسة</p>';

		$this->cards( array(
			array( 'label' => 'الموظفون النشطون', 'value' => $active_employees ),
			array( 'label' => 'أرسلوا اليوم', 'value' => $submitted_today, 'color' => '#1F9D7C' ),
			array( 'label' => 'لم يرسلوا', 'value' => $not_submitted, 'color' => '#D6483F' ),
			array( 'label' => 'تحديثات اليوم', 'value' => $updates_today ),
			array( 'label' => 'المشاكل المفتوحة', 'value' => $open_problems, 'color' => '#6488C9' ),
			array( 'label' => 'المشاكل الحرجة', 'value' => $critical_open, 'color' => '#D6483F' ),
		) );

		echo '<div class="et-panel">';
		echo '<h2>نسبة إرسال التحديثات اليوم</h2>';
		echo '<div class="et-progress"><div class="et-progress__bar" style="width:' . intval( $compliance ) . '%"></div></div>';
		echo '<div style="font-family:Cairo,sans-serif;font-weight:700;color:#3C3191;">' . intval( $compliance ) . '%</div>';
		echo '</div>';

		$not_list = ET_Updates::not_submitted_today();
		echo '<div class="et-panel">';
		echo '<h2>لم يرسلوا تحديث اليوم (' . count( $not_list ) . ')</h2>';
		if ( empty( $not_list ) ) {
			echo '<div class="et-empty">🎉 جميع الموظفين النشطين أرسلوا تحديثهم اليوم.</div>';
		} else {
			echo '<table class="et-table"><thead><tr><th>الموظف</th><th>القسم</th><th>آخر تحديث</th></tr></thead><tbody>';
			foreach ( $not_list as $row ) {
				$last = $row->last_update_date ? esc_html( $row->last_update_date ) : '—';
				echo '<tr><td>' . esc_html( $row->name ) . '</td><td>' . esc_html( $row->department_name ?: '—' ) . '</td><td>' . $last . '</td></tr>';
			}
			echo '</tbody></table>';
			echo '<p class="et-warn" style="margin-top:12px;">الإشعارات التلقائية عبر Email وWhatsApp ستتوفر ضمن المرحلة القادمة من النظام.</p>';
		}
		echo '</div>';

		$recent = ET_Updates::query( array( 'per_page' => 8, 'page' => 1 ) );
		echo '<div class="et-panel">';
		echo '<h2>آخر التحديثات</h2>';
		if ( empty( $recent['items'] ) ) {
			echo '<div class="et-empty">لا توجد تحديثات بعد.</div>';
		} else {
			echo '<table class="et-table"><thead><tr><th>الموظف</th><th>القسم</th><th>الإنجاز</th><th>المشكلة</th><th>التاريخ</th></tr></thead><tbody>';
			foreach ( $recent['items'] as $u ) {
				echo '<tr>';
				echo '<td>' . esc_html( $u->employee_name ) . '</td>';
				echo '<td>' . esc_html( $u->department_name ?: '—' ) . '</td>';
				echo '<td>' . esc_html( mb_substr( $u->achievements, 0, 60 ) ) . '</td>';
				echo '<td>' . ( $u->has_problem ? $this->badge_priority( $u->problem_priority ) : '—' ) . '</td>';
				echo '<td>' . esc_html( $u->update_date ) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
			echo '<p style="margin-top:12px;"><a href="' . esc_url( admin_url( 'admin.php?page=et-updates' ) ) . '">عرض كل التحديثات ‹</a></p>';
		}
		echo '</div>';

		$recurring = ET_Problems::most_recurring( 5 );
		if ( ! empty( $recurring ) ) {
			echo '<div class="et-panel">';
			echo '<h2>أكثر المشاكل تكرارًا</h2>';
			echo '<ol style="margin:0;padding-inline-start:20px;font-size:13px;">';
			foreach ( $recurring as $r ) {
				echo '<li style="margin-bottom:6px;">' . esc_html( $r->title ) . ' — <strong>' . intval( $r->occurrences ) . '</strong> مرة</li>';
			}
			echo '</ol></div>';
		}

		echo '</div>';
	}

	/* ---------------------------------------------------------------
	   الموظفون
	--------------------------------------------------------------- */
	public function page_employees() {
		$this->guard();
		$notice = '';

		if ( ! empty( $_POST['et_action'] ) && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$action = sanitize_text_field( $_POST['et_action'] );
			if ( $action === 'save_employee' ) {
				$data = array(
					'name'          => sanitize_text_field( $_POST['name'] ?? '' ),
					'department_id' => intval( $_POST['department_id'] ?? 0 ),
					'manager_name'  => sanitize_text_field( $_POST['manager_name'] ?? '' ),
					'phone'         => sanitize_text_field( $_POST['phone'] ?? '' ),
					'email'         => sanitize_email( $_POST['email'] ?? '' ),
					'shift'         => sanitize_text_field( $_POST['shift'] ?? 'both' ),
					'access_code'   => sanitize_text_field( $_POST['access_code'] ?? '' ),
					'status'        => sanitize_text_field( $_POST['status'] ?? 'active' ),
					'att_morning_start_override' => sanitize_text_field( $_POST['att_morning_start_override'] ?? '' ),
					'att_morning_end_override'   => sanitize_text_field( $_POST['att_morning_end_override'] ?? '' ),
					'att_evening_start_override' => sanitize_text_field( $_POST['att_evening_start_override'] ?? '' ),
					'att_evening_end_override'   => sanitize_text_field( $_POST['att_evening_end_override'] ?? '' ),
				);
				$clean_code = ET_Employees::sanitize_code( $data['access_code'] );
				if ( $data['name'] === '' ) {
					$notice = '<div class="notice notice-error"><p>اسم الموظف مطلوب.</p></div>';
				} elseif ( $clean_code === '' ) {
					$notice = '<div class="notice notice-error"><p>رمز الدخول الثابت مطلوب — الرجاء تحديد رمز للموظف.</p></div>';
				} elseif ( ET_Employees::code_taken( $clean_code, intval( $_POST['employee_id'] ?? 0 ) ) ) {
					$notice = '<div class="notice notice-error"><p>رمز الدخول هذا مستخدم بالفعل لموظف آخر، الرجاء اختيار رمز مختلف.</p></div>';
				} else {
					$id = intval( $_POST['employee_id'] ?? 0 );
					if ( $id > 0 ) {
						ET_Employees::update( $id, $data );
						$notice = '<div class="notice notice-success"><p>تم تحديث بيانات الموظف.</p></div>';
					} else {
						ET_Employees::create( $data );
						$notice = '<div class="notice notice-success"><p>تم إضافة الموظف بنجاح.</p></div>';
					}
				}
			} elseif ( $action === 'deactivate_employee' ) {
				ET_Employees::deactivate( intval( $_POST['employee_id'] ?? 0 ) );
				$notice = '<div class="notice notice-success"><p>تم تعطيل الموظف.</p></div>';
			}
		}

		$args = array(
			'search'        => sanitize_text_field( $_GET['s'] ?? '' ),
			'department_id' => intval( $_GET['department_id'] ?? 0 ),
			'status'        => sanitize_text_field( $_GET['status'] ?? '' ),
			'page'          => max( 1, intval( $_GET['paged'] ?? 1 ) ),
			'per_page'      => 20,
		);
		$result = ET_Employees::query( $args );
		$departments = ET_Departments::all();
		$base_url = remove_query_arg( 'paged' );

		$edit_employee = null;
		if ( ! empty( $_GET['edit'] ) ) {
			$edit_employee = ET_Employees::get( intval( $_GET['edit'] ) );
		}

		echo '<div class="wrap et-wrap">';
		echo $notice;
		echo '<h1 class="et-h1">الموظفون</h1>';
		echo '<p class="et-sub">إدارة قائمة الموظفين النشطين الذين تظهر أسماؤهم للموظف عند اختيار اسمه.</p>';

		// نموذج الإضافة/التعديل
		echo '<div class="et-panel">';
		echo '<h2>' . ( $edit_employee ? 'تعديل موظف' : 'إضافة موظف جديد' ) . '</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_employee" />';
		if ( $edit_employee ) echo '<input type="hidden" name="employee_id" value="' . intval( $edit_employee->id ) . '" />';
		echo '<div class="et-form-grid">';
		echo '<div><label>الاسم *</label><input type="text" name="name" required value="' . esc_attr( $edit_employee->name ?? '' ) . '"></div>';
		echo '<div><label>القسم</label><select name="department_id"><option value="">— بدون قسم —</option>';
		foreach ( $departments as $d ) {
			$sel = ( $edit_employee && (int) $edit_employee->department_id === (int) $d->id ) ? 'selected' : '';
			echo '<option value="' . intval( $d->id ) . '" ' . $sel . '>' . esc_html( $d->name ) . '</option>';
		}
		echo '</select></div>';
		echo '<div><label>المدير المباشر</label><input type="text" name="manager_name" value="' . esc_attr( $edit_employee->manager_name ?? '' ) . '"></div>';
		echo '<div><label>رقم الجوال</label><input type="text" name="phone" value="' . esc_attr( $edit_employee->phone ?? '' ) . '"></div>';
		echo '<div><label>البريد الإلكتروني</label><input type="email" name="email" value="' . esc_attr( $edit_employee->email ?? '' ) . '"></div>';
		echo '<div><label>الفترة</label><select name="shift">';
		$cur_shift = $edit_employee->shift ?? 'both';
		echo '<option value="both" ' . selected( $cur_shift, 'both', false ) . '>كلا الفترتين</option>';
		echo '<option value="morning" ' . selected( $cur_shift, 'morning', false ) . '>صباحية</option>';
		echo '<option value="evening" ' . selected( $cur_shift, 'evening', false ) . '>مسائية</option>';
		echo '</select></div>';
		echo '<div><label>رمز الدخول الثابت *</label><input type="text" name="access_code" required value="' . esc_attr( $edit_employee->access_code ?? '' ) . '" placeholder="مثال: 1234" maxlength="10" inputmode="numeric"><p class="description" style="margin:4px 0 0;font-size:12px;color:#6B7684;">حدّد أنت رمز الدخول الثابت لهذا الموظف (أرقام فقط). هذا هو الرمز الذي يدخله الموظف مع اسمه لتسجيل الدخول من صفحة المتابعة.</p></div>';
		echo '<div><label>الحالة</label><select name="status">';
		echo '<option value="active" ' . selected( ( $edit_employee->status ?? 'active' ), 'active', false ) . '>نشط</option>';
		echo '<option value="inactive" ' . selected( ( $edit_employee->status ?? '' ), 'inactive', false ) . '>غير نشط</option>';
		echo '</select></div>';
		echo '</div>';

		echo '<div style="margin-top:16px;padding-top:14px;border-top:1px solid #E7E9EE;">';
		echo '<h3 style="margin:0 0 6px;font-size:14px;">أوقات دوام مخصّصة لهذا الموظف (اختياري)</h3>';
		echo '<p class="description" style="margin:0 0 10px;font-size:12px;color:#6B7684;">اترك أي حقل فارغًا ليُستخدم إعداد "الدوام" العام. تُستخدم فقط لتجاوز وقت بداية/نهاية فترة هذا الموظف بعينه، مثال: موظف يبدأ دوامه الصباحي الساعة 9 بدلًا من الإعداد العام 8.</p>';
		echo '<div class="et-form-grid">';
		echo '<div><label>بداية الفترة الصباحية (خاص بالموظف)</label><input type="time" name="att_morning_start_override" value="' . esc_attr( $edit_employee->att_morning_start_override ?? '' ) . '"></div>';
		echo '<div><label>نهاية الفترة الصباحية (خاص بالموظف)</label><input type="time" name="att_morning_end_override" value="' . esc_attr( $edit_employee->att_morning_end_override ?? '' ) . '"></div>';
		echo '<div><label>بداية الفترة المسائية (خاص بالموظف)</label><input type="time" name="att_evening_start_override" value="' . esc_attr( $edit_employee->att_evening_start_override ?? '' ) . '"></div>';
		echo '<div><label>نهاية الفترة المسائية (خاص بالموظف)</label><input type="time" name="att_evening_end_override" value="' . esc_attr( $edit_employee->att_evening_end_override ?? '' ) . '"></div>';
		echo '</div>';
		echo '</div>';
		echo '<p style="margin-top:14px;"><button type="submit" class="button button-primary">' . ( $edit_employee ? 'حفظ التعديلات' : 'إضافة الموظف' ) . '</button>';
		if ( $edit_employee ) echo ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=et-employees' ) ) . '">إلغاء</a>';
		echo '</p>';
		echo '</form></div>';

		// الفلاتر
		echo '<form method="get" class="et-filters">';
		echo '<input type="hidden" name="page" value="et-employees" />';
		echo '<div><label>بحث</label><input type="text" name="s" value="' . esc_attr( $args['search'] ) . '" placeholder="الاسم / البريد / الجوال"></div>';
		echo '<div><label>القسم</label><select name="department_id"><option value="">الكل</option>';
		foreach ( $departments as $d ) {
			echo '<option value="' . intval( $d->id ) . '" ' . selected( $args['department_id'], $d->id, false ) . '>' . esc_html( $d->name ) . '</option>';
		}
		echo '</select></div>';
		echo '<div><label>الحالة</label><select name="status"><option value="">الكل</option><option value="active" ' . selected( $args['status'], 'active', false ) . '>نشط</option><option value="inactive" ' . selected( $args['status'], 'inactive', false ) . '>غير نشط</option></select></div>';
		echo '<div><button type="submit" class="button">تصفية</button></div>';
		echo '</form>';

		echo '<div class="et-panel">';
		if ( empty( $result['items'] ) ) {
			echo '<div class="et-empty">لا يوجد موظفون مطابقون.</div>';
		} else {
			echo '<table class="et-table"><thead><tr><th>الاسم</th><th>القسم</th><th>المدير</th><th>الجوال</th><th>البريد</th><th>رمز الدخول</th><th>الحالة</th><th>تاريخ الإضافة</th><th>إجراءات</th></tr></thead><tbody>';
			foreach ( $result['items'] as $e ) {
				echo '<tr>';
				echo '<td>' . esc_html( $e->name ) . '</td>';
				echo '<td>' . esc_html( $e->department_name ?: '—' ) . '</td>';
				echo '<td>' . esc_html( $e->manager_name ?: '—' ) . '</td>';
				echo '<td>' . esc_html( $e->phone ?: '—' ) . '</td>';
				echo '<td>' . esc_html( $e->email ?: '—' ) . '</td>';
				echo '<td><code>' . esc_html( $e->access_code ?: '—' ) . '</code></td>';
				echo '<td>' . ( $e->status === 'active' ? '<span class="et-pill" style="background:#1F9D7C1A;color:#1F9D7C;border-color:#1F9D7C40;">نشط</span>' : '<span class="et-pill" style="background:#6B76841A;color:#6B7684;border-color:#6B768440;">غير نشط</span>' ) . '</td>';
				echo '<td>' . esc_html( mysql2date( 'Y-m-d', $e->created_at ) ) . '</td>';
				echo '<td>';
				echo '<a href="' . esc_url( admin_url( 'admin.php?page=et-employees&edit=' . $e->id ) ) . '">تعديل</a>';
				if ( $e->status === 'active' ) {
					echo ' | <form method="post" style="display:inline" onsubmit="return confirm(\'هل تريد تعطيل هذا الموظف؟\');">';
					wp_nonce_field( 'et_admin_action', 'et_nonce' );
					echo '<input type="hidden" name="et_action" value="deactivate_employee" /><input type="hidden" name="employee_id" value="' . intval( $e->id ) . '" />';
					echo '<button type="submit" class="button-link" style="color:#D6483F;">تعطيل</button></form>';
				}
				echo '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
			$this->pagination( $args['page'], $result['pages'], $base_url );
		}
		echo '</div></div>';
	}

	/* ---------------------------------------------------------------
	   الأقسام
	--------------------------------------------------------------- */
	public function page_departments() {
		$this->guard();
		$notice = '';

		if ( ! empty( $_POST['et_action'] ) && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$action = sanitize_text_field( $_POST['et_action'] );
			if ( $action === 'save_department' ) {
				$data = array(
					'name'         => sanitize_text_field( $_POST['name'] ?? '' ),
					'manager_name' => sanitize_text_field( $_POST['manager_name'] ?? '' ),
					'status'       => sanitize_text_field( $_POST['status'] ?? 'active' ),
				);
				if ( $data['name'] === '' ) {
					$notice = '<div class="notice notice-error"><p>اسم القسم مطلوب.</p></div>';
				} else {
					$id = intval( $_POST['department_id'] ?? 0 );
					if ( $id > 0 ) {
						ET_Departments::update( $id, $data );
						$notice = '<div class="notice notice-success"><p>تم تحديث القسم.</p></div>';
					} else {
						ET_Departments::create( $data );
						$notice = '<div class="notice notice-success"><p>تم إضافة القسم.</p></div>';
					}
				}
			} elseif ( $action === 'remove_department' ) {
				ET_Departments::delete_or_deactivate( intval( $_POST['department_id'] ?? 0 ) );
				$notice = '<div class="notice notice-success"><p>تم تحديث حالة القسم.</p></div>';
			}
		}

		$edit_department = ! empty( $_GET['edit'] ) ? ET_Departments::get( intval( $_GET['edit'] ) ) : null;
		$departments = ET_Departments::all();

		echo '<div class="wrap et-wrap">';
		echo $notice;
		echo '<h1 class="et-h1">الأقسام</h1>';
		echo '<p class="et-sub">تُستخدم الأقسام لتصنيف الموظفين والتحديثات والمشاكل، وتظهر في التقارير حسب القسم.</p>';

		echo '<div class="et-panel">';
		echo '<h2>' . ( $edit_department ? 'تعديل قسم' : 'إضافة قسم جديد' ) . '</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_department" />';
		if ( $edit_department ) echo '<input type="hidden" name="department_id" value="' . intval( $edit_department->id ) . '" />';
		echo '<div class="et-form-grid">';
		echo '<div><label>اسم القسم *</label><input type="text" name="name" required value="' . esc_attr( $edit_department->name ?? '' ) . '"></div>';
		echo '<div><label>مدير القسم</label><input type="text" name="manager_name" value="' . esc_attr( $edit_department->manager_name ?? '' ) . '"></div>';
		echo '<div><label>الحالة</label><select name="status">';
		echo '<option value="active" ' . selected( ( $edit_department->status ?? 'active' ), 'active', false ) . '>نشط</option>';
		echo '<option value="inactive" ' . selected( ( $edit_department->status ?? '' ), 'inactive', false ) . '>غير نشط</option>';
		echo '</select></div>';
		echo '</div>';
		echo '<p style="margin-top:14px;"><button type="submit" class="button button-primary">' . ( $edit_department ? 'حفظ التعديلات' : 'إضافة القسم' ) . '</button>';
		if ( $edit_department ) echo ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=et-departments' ) ) . '">إلغاء</a>';
		echo '</p></form></div>';

		echo '<div class="et-panel">';
		if ( empty( $departments ) ) {
			echo '<div class="et-empty">لا توجد أقسام بعد.</div>';
		} else {
			echo '<table class="et-table"><thead><tr><th>القسم</th><th>المدير</th><th>الحالة</th><th>تاريخ الإضافة</th><th>إجراءات</th></tr></thead><tbody>';
			foreach ( $departments as $d ) {
				echo '<tr>';
				echo '<td>' . esc_html( $d->name ) . '</td>';
				echo '<td>' . esc_html( $d->manager_name ?: '—' ) . '</td>';
				echo '<td>' . ( $d->status === 'active' ? '<span class="et-pill" style="background:#1F9D7C1A;color:#1F9D7C;border-color:#1F9D7C40;">نشط</span>' : '<span class="et-pill" style="background:#6B76841A;color:#6B7684;border-color:#6B768440;">غير نشط</span>' ) . '</td>';
				echo '<td>' . esc_html( mysql2date( 'Y-m-d', $d->created_at ) ) . '</td>';
				echo '<td>';
				echo '<a href="' . esc_url( admin_url( 'admin.php?page=et-departments&edit=' . $d->id ) ) . '">تعديل</a>';
				echo ' | <form method="post" style="display:inline" onsubmit="return confirm(\'سيتم تعطيل القسم أو حذفه إن لم يكن مرتبطًا بموظفين. متابعة؟\');">';
				wp_nonce_field( 'et_admin_action', 'et_nonce' );
				echo '<input type="hidden" name="et_action" value="remove_department" /><input type="hidden" name="department_id" value="' . intval( $d->id ) . '" />';
				echo '<button type="submit" class="button-link" style="color:#D6483F;">حذف/تعطيل</button></form>';
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div></div>';
	}

	/* ---------------------------------------------------------------
	   المهام الأسبوعية — الإدارة تضيف مهام لكل موظف، والموظف يعلّمها منجزة من واجهته
	--------------------------------------------------------------- */
	public function page_weekly_tasks() {
		$this->guard();
		$notice = '';

		if ( ! empty( $_POST['et_action'] ) && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$action = sanitize_text_field( $_POST['et_action'] );

			if ( $action === 'add_weekly_tasks' ) {
				$employee_id     = intval( $_POST['employee_id'] ?? 0 );
				$week_start      = sanitize_text_field( $_POST['week_start_date'] ?? '' );
				$titles_raw      = isset( $_POST['tasks_title'] ) ? (array) $_POST['tasks_title'] : array();
				$days_raw        = isset( $_POST['tasks_day'] ) ? (array) $_POST['tasks_day'] : array();
				$priorities_raw  = isset( $_POST['tasks_priority'] ) ? (array) $_POST['tasks_priority'] : array();
				$notify_employee = ! empty( $_POST['notify_employee'] );
				$employee        = $employee_id ? ET_Employees::get( $employee_id ) : null;

				if ( ! $employee ) {
					$notice = '<div class="notice notice-error"><p>الرجاء اختيار موظف صحيح.</p></div>';
				} elseif ( empty( $week_start ) ) {
					$notice = '<div class="notice notice-error"><p>الرجاء تحديد بداية الأسبوع.</p></div>';
				} else {
					// نحسم التاريخ إلى "أحد" الأسبوع الصحيح حسب توقيت الموقع (نفس منطق تبويب الإدارة بالمنصة).
					$week_start = ET_WeeklyTasks::normalize_week_start( $week_start );
					$created = array();
					foreach ( $titles_raw as $i => $raw_title ) {
						$title = sanitize_text_field( trim( (string) $raw_title ) );
						if ( $title === '' ) continue;

						$day      = sanitize_text_field( $days_raw[ $i ] ?? '' );
						$priority = sanitize_text_field( $priorities_raw[ $i ] ?? 'medium' );

						ET_WeeklyTasks::create( array(
							'employee_id'     => $employee->id,
							'department_id'   => $employee->department_id,
							'week_start_date' => $week_start,
							'task_day'        => $day,
							'title'           => $title,
							'priority'        => $priority,
						) );

						$created[] = array( 'title' => $title, 'task_day' => $day, 'priority' => $priority );
					}

					if ( empty( $created ) ) {
						$notice = '<div class="notice notice-error"><p>الرجاء كتابة مهمة واحدة على الأقل.</p></div>';
					} else {
						$notice = '<div class="notice notice-success"><p>تمت إضافة ' . count( $created ) . ' مهمة لـ' . esc_html( $employee->name ) . '.</p></div>';

						if ( $notify_employee ) {
							$diag = et_send_weekly_tasks_notification( $employee, $created );
							if ( ! empty( $diag['ok'] ) ) {
								$notice .= '<div class="notice notice-success"><p>✅ تم إرسال بريد إشعار للموظف على ' . esc_html( $diag['to'] ) . '.</p></div>';
							} else {
								$notice .= '<div class="notice notice-warning"><p>⚠️ تمت إضافة المهام، لكن تعذّر إرسال بريد الإشعار: ' . esc_html( $diag['error'] ?? 'خطأ غير معروف' ) . '</p></div>';
							}
						}
					}
				}
			} elseif ( $action === 'delete_weekly_task' ) {
				ET_WeeklyTasks::delete( intval( $_POST['task_id'] ?? 0 ) );
				$notice = '<div class="notice notice-success"><p>تم حذف المهمة.</p></div>';
			}
		}

		$args = array(
			'employee_id'     => intval( $_GET['employee_id'] ?? 0 ),
			'department_id'   => intval( $_GET['department_id'] ?? 0 ),
			'week_start_date' => sanitize_text_field( $_GET['week_start_date'] ?? '' ),
			'task_day'        => sanitize_text_field( $_GET['task_day'] ?? '' ),
			'status'          => sanitize_text_field( $_GET['status'] ?? '' ),
			'page'            => max( 1, intval( $_GET['paged'] ?? 1 ) ),
			'per_page'        => 20,
		);
		$result      = ET_WeeklyTasks::query( $args );
		$departments = ET_Departments::all();
		$employees   = ET_Employees::all();
		$base_url    = remove_query_arg( 'paged' );
		$this_week   = ET_WeeklyTasks::current_week_start();

		$day_options = '<option value="">غير محدد</option>';
		foreach ( ET_WeeklyTasks::DAYS as $d ) {
			$day_options .= '<option value="' . esc_attr( $d ) . '">' . esc_html( ET_WeeklyTasks::day_label( $d ) ) . '</option>';
		}
		$priority_options = '';
		foreach ( ET_WeeklyTasks::PRIORITIES as $p ) {
			$priority_options .= '<option value="' . esc_attr( $p ) . '" ' . selected( $p, 'medium', false ) . '>' . esc_html( ET_WeeklyTasks::priority_label( $p ) ) . '</option>';
		}

		echo '<div class="wrap et-wrap">';
		echo $notice;
		echo '<h1 class="et-h1">المهام الأسبوعية</h1>';
		echo '<p class="et-sub">أضف مهام الأسبوع لكل موظف — لكل مهمة حدد اليوم المستهدف (الأحد إلى الخميس) ومدى أهميتها، ويصل للموظف بريد إشعار فور الإضافة.</p>';

		echo '<div class="et-panel">';
		echo '<h2 style="margin-top:0;">إضافة مهام</h2>';
		echo '<form method="post" id="et-add-tasks-form">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="add_weekly_tasks" />';
		echo '<div class="et-form-grid">';
		echo '<div><label>الموظف *</label><select name="employee_id" required><option value="">— اختر —</option>';
		foreach ( $employees as $e ) {
			echo '<option value="' . esc_attr( $e->id ) . '">' . esc_html( $e->name ) . ( $e->department_name ? ' — ' . esc_html( $e->department_name ) : '' ) . '</option>';
		}
		echo '</select></div>';
		echo '<div><label>بداية الأسبوع *</label><input type="date" name="week_start_date" required value="' . esc_attr( $this_week ) . '"></div>';
		echo '</div>';

		echo '<label style="display:block;font-size:12px;font-weight:700;color:#3C3191;margin:16px 0 6px;font-family:\'Cairo\',sans-serif;">المهام</label>';
		echo '<div id="et-task-rows">';
		echo '<div class="et-task-row">';
		echo '<input type="text" name="tasks_title[]" placeholder="نص المهمة" required>';
		echo '<select name="tasks_day[]" class="et-day-select">' . $day_options . '</select>';
		echo '<select name="tasks_priority[]" class="et-priority-select">' . $priority_options . '</select>';
		echo '<button type="button" class="button-link et-remove-row" style="color:#D6483F;">حذف</button>';
		echo '</div>';
		echo '</div>';
		echo '<p style="margin-top:6px;"><button type="button" class="button" id="et-add-row-btn">+ إضافة مهمة أخرى</button></p>';

		echo '<label style="display:flex;align-items:center;gap:6px;font-size:13px;margin-top:10px;"><input type="checkbox" name="notify_employee" value="1" checked> إرسال بريد إلكتروني للموظف بإشعاره أن لديه مهامًا جديدة</label>';

		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">إضافة المهام</button></p>';
		echo '</form>';
		echo '</div>';

		echo "<script>
		(function(){
			var wrap = document.getElementById('et-task-rows');
			function bindRemove(row){
				var btn = row.querySelector('.et-remove-row');
				btn.addEventListener('click', function(){
					if(wrap.querySelectorAll('.et-task-row').length > 1){ row.remove(); }
				});
			}
			var addBtn = document.getElementById('et-add-row-btn');
			if(addBtn){
				addBtn.addEventListener('click', function(){
					var rows = wrap.querySelectorAll('.et-task-row');
					var clone = rows[0].cloneNode(true);
					clone.querySelector('input[type=text]').value = '';
					clone.querySelector('.et-day-select').selectedIndex = 0;
					clone.querySelector('.et-priority-select').value = 'medium';
					wrap.appendChild(clone);
					bindRemove(clone);
				});
			}
			wrap.querySelectorAll('.et-task-row').forEach(bindRemove);
		})();
		</script>";

		echo '<form method="get" class="et-filters">';
		echo '<input type="hidden" name="page" value="et-weekly-tasks" />';
		echo '<div><label>الموظف</label><select name="employee_id"><option value="">الكل</option>';
		foreach ( $employees as $e ) echo '<option value="' . intval( $e->id ) . '" ' . selected( $args['employee_id'], $e->id, false ) . '>' . esc_html( $e->name ) . '</option>';
		echo '</select></div>';
		echo '<div><label>القسم</label><select name="department_id"><option value="">الكل</option>';
		foreach ( $departments as $d ) echo '<option value="' . intval( $d->id ) . '" ' . selected( $args['department_id'], $d->id, false ) . '>' . esc_html( $d->name ) . '</option>';
		echo '</select></div>';
		echo '<div><label>الأسبوع</label><input type="date" name="week_start_date" value="' . esc_attr( $args['week_start_date'] ) . '"></div>';
		echo '<div><label>اليوم</label><select name="task_day"><option value="">الكل</option>';
		foreach ( ET_WeeklyTasks::DAYS as $d ) echo '<option value="' . esc_attr( $d ) . '" ' . selected( $args['task_day'], $d, false ) . '>' . esc_html( ET_WeeklyTasks::day_label( $d ) ) . '</option>';
		echo '</select></div>';
		echo '<div><label>الحالة</label><select name="status"><option value="">الكل</option><option value="pending" ' . selected( $args['status'], 'pending', false ) . '>لم تنجز</option><option value="done" ' . selected( $args['status'], 'done', false ) . '>منجزة</option></select></div>';
		echo '<div><button type="submit" class="button">تصفية</button></div>';
		echo '</form>';

		echo '<div class="et-panel">';
		if ( empty( $result['items'] ) ) {
			echo '<div class="et-empty">لا توجد مهام مطابقة.</div>';
		} else {
			echo '<table class="et-table"><thead><tr><th>الموظف</th><th>القسم</th><th>الأسبوع</th><th>اليوم</th><th>المهمة</th><th>الأهمية</th><th>الحالة</th><th>تاريخ الإضافة</th><th></th></tr></thead><tbody>';
			foreach ( $result['items'] as $t ) {
				echo '<tr>';
				echo '<td>' . esc_html( $t->employee_name ?: '—' ) . '</td>';
				echo '<td>' . esc_html( $t->department_name ?: '—' ) . '</td>';
				echo '<td>' . esc_html( $t->week_start_date ) . '</td>';
				echo '<td>' . esc_html( ET_WeeklyTasks::day_label( $t->task_day ) ) . '</td>';
				echo '<td>' . esc_html( $t->title ) . '</td>';
				echo '<td>' . $this->badge_task_priority( $t->priority ) . '</td>';
				echo '<td>' . ( $t->status === 'done'
					? '<span class="et-pill" style="background:#1F9D7C1A;color:#1F9D7C;border-color:#1F9D7C40;">منجزة</span>'
					: '<span class="et-pill" style="background:#6B76841A;color:#6B7684;border-color:#6B768440;">لم تنجز</span>' ) . '</td>';
				echo '<td>' . esc_html( mysql2date( 'Y-m-d', $t->created_at ) ) . '</td>';
				echo '<td><form method="post" style="display:inline" onsubmit="return confirm(\'حذف هذه المهمة؟\');">';
				wp_nonce_field( 'et_admin_action', 'et_nonce' );
				echo '<input type="hidden" name="et_action" value="delete_weekly_task" /><input type="hidden" name="task_id" value="' . intval( $t->id ) . '" />';
				echo '<button type="submit" class="button-link" style="color:#D6483F;">حذف</button></form></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
			$this->pagination( $args['page'], $result['pages'], $base_url );
		}
		echo '</div></div>';
	}

	/* ---------------------------------------------------------------
	   التقارير والتصدير (Excel/CSV)
	--------------------------------------------------------------- */
	public function page_reports() {
		$this->guard();

		$departments = ET_Departments::all();
		$employees   = ET_Employees::all();

		echo '<div class="wrap et-wrap">';
		echo '<h1 class="et-h1">التقارير والتصدير</h1>';
		echo '<p class="et-sub">صدّر التحديثات اليومية أو المشاكل إلى ملف Excel (CSV) — حدد نطاق التاريخ والقسم/الموظف اختياريًا، واترك الحقل فارغًا لتضمين الكل.</p>';

		echo '<div class="et-panel">';
		echo '<h2 style="margin-top:0;">تصدير التحديثات اليومية</h2>';
		$this->render_export_form( 'updates', $departments, $employees );
		echo '</div>';

		echo '<div class="et-panel" style="margin-top:20px;">';
		echo '<h2 style="margin-top:0;">تصدير المشاكل</h2>';
		$this->render_export_form( 'problems', $departments, $employees );
		echo '</div>';

		echo '<div class="et-panel" style="margin-top:20px;">';
		echo '<h2 style="margin-top:0;">تقرير أداء المهام لكل موظف</h2>';
		echo '<p class="et-sub">اختر نطاق تاريخ (يمكن أن يجمع عدة أسابيع معًا) وموظفًا معينًا اختياريًا. لكل موظف: عدد المهام المسندة له بهذا النطاق، المنجزة منها، المتأخرة (بنوعين: حسب تاريخ الاستحقاق المحدد لها إن وُجد، وحسب يوم العمل الذي أُسندت له)، ونسبة الإنجاز.</p>';

		$report_date_from = sanitize_text_field( $_GET['report_date_from'] ?? '' );
		if ( empty( $report_date_from ) ) $report_date_from = ET_WeeklyTasks::current_week_start();
		$report_date_to = sanitize_text_field( $_GET['report_date_to'] ?? '' );
		if ( empty( $report_date_to ) ) $report_date_to = $report_date_from;
		$report_employee_id = isset( $_GET['report_employee_id'] ) ? (int) $_GET['report_employee_id'] : 0;

		echo '<form method="get" class="et-filters" style="margin-bottom:16px;">';
		echo '<input type="hidden" name="page" value="et-reports" />';
		echo '<div><label>من تاريخ</label><input type="date" name="report_date_from" value="' . esc_attr( $report_date_from ) . '"></div>';
		echo '<div><label>إلى تاريخ</label><input type="date" name="report_date_to" value="' . esc_attr( $report_date_to ) . '"></div>';
		echo '<div><label>الموظف</label><select name="report_employee_id"><option value="0">— كل الموظفين —</option>';
		foreach ( $employees as $e ) {
			echo '<option value="' . esc_attr( $e->id ) . '" ' . selected( $report_employee_id, $e->id, false ) . '>' . esc_html( $e->name ) . '</option>';
		}
		echo '</select></div>';
		echo '<div><button type="submit" class="button button-primary">عرض</button></div>';
		echo '</form>';

		$report_rows = ET_WeeklyTasks::employee_stats_for_range( $report_date_from, $report_date_to, $report_employee_id );

		if ( empty( $report_rows ) ) {
			echo '<div class="et-empty">لا توجد أي مهام مسندة لأي موظف بهذا النطاق.</div>';
		} else {
			echo '<p class="et-sub" style="margin:0 0 8px;">اضغط أي رقم بالجدول (مسندة/منجزة/متأخرة) لعرض قائمة المهام نفسها.</p>';
			echo '<table class="et-table"><thead><tr><th>الموظف</th><th>المهام المسندة</th><th>المنجزة</th><th>متأخرة (تاريخ الاستحقاق)</th><th>متأخرة (يوم العمل المحدد)</th><th>نسبة الإنجاز</th></tr></thead><tbody>';

			$categories = array(
				'assigned'    => 'المهام المسندة',
				'completed'   => 'المهام المنجزة',
				'delayed_due' => 'المهام المتأخرة (حسب تاريخ الاستحقاق)',
				'delayed_day' => 'المهام المتأخرة (حسب يوم العمل المحدد)',
			);

			foreach ( $report_rows as $row ) {
				$eid = (int) $row['employee_id'];
				echo '<tr>';
				echo '<td>' . esc_html( $row['name'] ) . '</td>';
				echo '<td><span class="et-report-count" data-emp="' . $eid . '" data-cat="assigned">' . (int) $row['assigned'] . '</span></td>';
				echo '<td><span class="et-report-count" data-emp="' . $eid . '" data-cat="completed">' . (int) $row['completed'] . '</span></td>';
				echo '<td><span class="et-report-count" data-emp="' . $eid . '" data-cat="delayed_due"' . ( $row['delayed_due'] > 0 ? ' style="color:#D6483F;font-weight:700;"' : '' ) . '>' . (int) $row['delayed_due'] . '</span></td>';
				echo '<td><span class="et-report-count" data-emp="' . $eid . '" data-cat="delayed_day"' . ( $row['delayed_day'] > 0 ? ' style="color:#D6483F;font-weight:700;"' : '' ) . '>' . (int) $row['delayed_day'] . '</span></td>';
				echo '<td>' . (int) $row['completion_percent'] . '٪</td>';
				echo '</tr>';

				echo '<tr class="et-report-detail-row" id="et-report-detail-' . $eid . '" style="display:none;"><td colspan="6" style="background:#FAFBFC;">';
				foreach ( $categories as $cat_key => $cat_label ) {
					$tasks = $row[ $cat_key . '_tasks' ];
					echo '<div class="et-report-detail-cat" data-cat="' . esc_attr( $cat_key ) . '" style="display:none;">';
					echo '<strong>' . esc_html( $cat_label ) . ':</strong>';
					if ( empty( $tasks ) ) {
						echo '<div class="et-empty" style="padding:8px 0;">لا توجد مهام بهذا التصنيف.</div>';
					} else {
						echo '<ul style="margin:8px 0 0; padding-right:18px;">';
						foreach ( $tasks as $t ) {
							echo '<li>' . esc_html( $t['title'] ) . ' <span style="color:#6B7684;font-size:11px;">(' . esc_html( $t['day_label'] ) . ' — أسبوع ' . esc_html( $t['week_start_date'] ) . ')</span></li>';
						}
						echo '</ul>';
					}
					echo '</div>';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';

			echo "<script>
			(function(){
				document.querySelectorAll('.et-report-count').forEach(function(el){
					el.style.cursor = 'pointer';
					el.style.textDecoration = 'underline dotted';
					el.addEventListener('click', function(){
						var emp = el.getAttribute('data-emp');
						var cat = el.getAttribute('data-cat');
						var row = document.getElementById('et-report-detail-' + emp);
						if(!row) return;
						var target = row.querySelector('.et-report-detail-cat[data-cat=\"' + cat + '\"]');
						var wasOpenForThis = row.style.display !== 'none' && target && target.style.display !== 'none';
						row.querySelectorAll('.et-report-detail-cat').forEach(function(c){ c.style.display = 'none'; });
						if(wasOpenForThis){
							row.style.display = 'none';
						} else {
							row.style.display = '';
							if(target) target.style.display = '';
						}
					});
				});
			})();
			</script>";

			echo '<form method="get" style="margin-top:12px;">';
			echo '<input type="hidden" name="page" value="et-reports" />';
			echo '<input type="hidden" name="et_export" value="weekly_task_report" />';
			echo '<input type="hidden" name="report_date_from" value="' . esc_attr( $report_date_from ) . '" />';
			echo '<input type="hidden" name="report_date_to" value="' . esc_attr( $report_date_to ) . '" />';
			echo '<input type="hidden" name="report_employee_id" value="' . esc_attr( $report_employee_id ) . '" />';
			wp_nonce_field( 'et_export_weekly_task_report' );
			echo '<button type="submit" class="button button-primary">⬇️ تنزيل هذا التقرير Excel (CSV)</button>';
			echo '</form>';
		}
		echo '</div>';

		echo '</div>';
	}

	/** يطبع نموذج فلاتر تصدير واحد (تحديثات أو مشاكل) — يرسل GET يفعّل handle_export() ويبدأ تنزيل CSV مباشرة */
	private function render_export_form( $type, $departments, $employees ) {
		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="et-reports" />';
		echo '<input type="hidden" name="et_export" value="' . esc_attr( $type ) . '" />';
		wp_nonce_field( 'et_export_' . $type );

		echo '<div class="et-form-grid">';
		echo '<div><label>من تاريخ</label><input type="date" name="date_from"></div>';
		echo '<div><label>إلى تاريخ</label><input type="date" name="date_to"></div>';

		echo '<div><label>القسم</label><select name="department_id"><option value="">— الكل —</option>';
		foreach ( $departments as $d ) {
			echo '<option value="' . esc_attr( $d->id ) . '">' . esc_html( $d->name ) . '</option>';
		}
		echo '</select></div>';

		echo '<div><label>الموظف</label><select name="employee_id"><option value="">— الكل —</option>';
		foreach ( $employees as $e ) {
			echo '<option value="' . esc_attr( $e->id ) . '">' . esc_html( $e->name ) . '</option>';
		}
		echo '</select></div>';
		echo '</div>';

		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">⬇️ تنزيل ملف Excel (CSV)</button></p>';
		echo '</form>';
	}

	/* ---------------------------------------------------------------
	   التحديثات اليومية
	--------------------------------------------------------------- */
	public function page_updates() {
		$this->guard();

		if ( ! empty( $_GET['view'] ) ) {
			$this->render_update_detail( intval( $_GET['view'] ) );
			return;
		}

		$args = array(
			'search'        => sanitize_text_field( $_GET['s'] ?? '' ),
			'employee_id'   => intval( $_GET['employee_id'] ?? 0 ),
			'department_id' => intval( $_GET['department_id'] ?? 0 ),
			'has_problem'   => isset( $_GET['has_problem'] ) && $_GET['has_problem'] !== '' ? intval( $_GET['has_problem'] ) : '',
			'date_from'     => sanitize_text_field( $_GET['date_from'] ?? '' ),
			'date_to'       => sanitize_text_field( $_GET['date_to'] ?? '' ),
			'page'          => max( 1, intval( $_GET['paged'] ?? 1 ) ),
			'per_page'      => 20,
		);
		$result = ET_Updates::query( $args );
		$departments = ET_Departments::all();
		$base_url = remove_query_arg( 'paged' );

		echo '<div class="wrap et-wrap">';
		echo '<h1 class="et-h1">التحديثات اليومية</h1>';
		echo '<p class="et-sub">جميع التحديثات المُرسلة من الموظفين، مع إمكانية البحث والتصفية.</p>';

		echo '<form method="get" class="et-filters">';
		echo '<input type="hidden" name="page" value="et-updates" />';
		echo '<div><label>بحث</label><input type="text" name="s" value="' . esc_attr( $args['search'] ) . '" placeholder="كلمة داخل التحديث"></div>';
		echo '<div><label>القسم</label><select name="department_id"><option value="">الكل</option>';
		foreach ( $departments as $d ) echo '<option value="' . intval( $d->id ) . '" ' . selected( $args['department_id'], $d->id, false ) . '>' . esc_html( $d->name ) . '</option>';
		echo '</select></div>';
		echo '<div><label>يحتوي مشكلة؟</label><select name="has_problem"><option value="">الكل</option><option value="1" ' . selected( $args['has_problem'], 1, false ) . '>نعم</option><option value="0" ' . selected( $args['has_problem'], 0, false ) . '>لا</option></select></div>';
		echo '<div><label>من تاريخ</label><input type="date" name="date_from" value="' . esc_attr( $args['date_from'] ) . '"></div>';
		echo '<div><label>إلى تاريخ</label><input type="date" name="date_to" value="' . esc_attr( $args['date_to'] ) . '"></div>';
		echo '<div><button type="submit" class="button">تصفية</button></div>';
		echo '</form>';

		echo '<div class="et-panel">';
		if ( empty( $result['items'] ) ) {
			echo '<div class="et-empty">لا توجد تحديثات مطابقة.</div>';
		} else {
			echo '<table class="et-table"><thead><tr><th>الموظف</th><th>القسم</th><th>الإنجاز</th><th>المشكلة</th><th>الأولوية</th><th>التاريخ</th><th></th></tr></thead><tbody>';
			foreach ( $result['items'] as $u ) {
				$view_url = admin_url( 'admin.php?page=et-updates&view=' . $u->id );
				echo '<tr>';
				echo '<td>' . esc_html( $u->employee_name ) . '</td>';
				echo '<td>' . esc_html( $u->department_name ?: '—' ) . '</td>';
				echo '<td>' . esc_html( mb_substr( $u->achievements, 0, 50 ) ) . '</td>';
				echo '<td>' . ( $u->has_problem ? esc_html( mb_substr( $u->problem_description, 0, 40 ) ) : '—' ) . '</td>';
				echo '<td>' . ( $u->has_problem ? $this->badge_priority( $u->problem_priority ) : '—' ) . '</td>';
				echo '<td>' . esc_html( $u->update_date ) . '</td>';
				echo '<td><a href="' . esc_url( $view_url ) . '">عرض ‹</a></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
			$this->pagination( $args['page'], $result['pages'], $base_url );
		}
		echo '</div></div>';
	}

	private function render_update_detail( $id ) {
		$u = ET_Updates::get( $id );
		echo '<div class="wrap et-wrap">';
		echo '<a class="et-back-link" href="' . esc_url( admin_url( 'admin.php?page=et-updates' ) ) . '">‹ رجوع لكل التحديثات</a>';
		if ( ! $u ) { echo '<div class="et-empty">التحديث غير موجود.</div></div>'; return; }

		$employee = ET_Employees::get( $u->employee_id );
		$dept = $u->department_id ? ET_Departments::get( $u->department_id ) : null;

		echo '<h1 class="et-h1">تفاصيل التحديث #' . intval( $u->id ) . '</h1>';
		echo '<div class="et-panel">';
		echo '<div class="et-detail-grid">';
		echo '<div class="et-detail-item"><label>الموظف</label><div class="val">' . esc_html( $employee->name ?? '—' ) . '</div></div>';
		echo '<div class="et-detail-item"><label>القسم</label><div class="val">' . esc_html( $dept->name ?? '—' ) . '</div></div>';
		echo '<div class="et-detail-item"><label>التاريخ</label><div class="val">' . esc_html( $u->update_date ) . '</div></div>';
		echo '<div class="et-detail-item"><label>وقت الإرسال</label><div class="val">' . esc_html( mysql2date( 'Y-m-d H:i', $u->created_at ) ) . '</div></div>';
		echo '</div>';

		echo '<div class="et-detail-item" style="margin-bottom:14px;"><label>الإنجاز</label><div class="val">' . esc_html( $u->achievements ?: '—' ) . '</div></div>';
		echo '<div class="et-detail-item" style="margin-bottom:14px;"><label>الأعمال الحالية</label><div class="val">' . esc_html( $u->current_tasks ?: '—' ) . '</div></div>';

		if ( $u->has_problem ) {
			echo '<div class="et-detail-grid">';
			echo '<div class="et-detail-item"><label>المشكلة</label><div class="val">' . esc_html( $u->problem_description ?: '—' ) . '</div></div>';
			echo '<div class="et-detail-item"><label>الأولوية / التأثير</label><div class="val">' . $this->badge_priority( $u->problem_priority ) . ' — ' . esc_html( $u->problem_impact ?: '' ) . '</div></div>';
			echo '</div>';
		}
		if ( $u->assistance_required ) {
			echo '<div class="et-detail-item" style="margin-bottom:14px;"><label>المساعدة المطلوبة</label><div class="val">' . esc_html( $u->assistance_description ?: '—' ) . '</div></div>';
		}
		echo '<div class="et-detail-item" style="margin-bottom:14px;"><label>خطة الغد</label><div class="val">' . esc_html( $u->tomorrow_plan ?: '—' ) . '</div></div>';

		$attachments = ! empty( $u->attachments ) ? json_decode( $u->attachments, true ) : array();
		echo '<div class="et-detail-item"><label>المرفقات</label><div class="val">';
		if ( empty( $attachments ) ) {
			echo '—';
		} else {
			foreach ( $attachments as $att ) {
				echo '<a href="' . esc_url( $att['url'] ) . '" target="_blank" rel="noopener">📎 ' . esc_html( $att['name'] ) . '</a><br/>';
			}
		}
		echo '</div></div>';

		if ( $u->has_problem ) {
			$problem = null;
			global $wpdb;
			$ptable = ET_Database::table( 'problems' );
			$problem = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$ptable} WHERE update_id = %d", $u->id ) );
			if ( $problem ) {
				echo '<p style="margin-top:16px;"><a class="button" href="' . esc_url( admin_url( 'admin.php?page=et-problems&view=' . $problem->id ) ) . '">فتح المشكلة المرتبطة ‹</a></p>';
			}
		}

		echo '</div></div>';
	}

	/* ---------------------------------------------------------------
	   المشاكل
	--------------------------------------------------------------- */
	public function page_problems() {
		$this->guard();

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'update_problem' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$pid = intval( $_POST['problem_id'] ?? 0 );
			ET_Problems::update_admin_fields( $pid, array(
				'status'      => sanitize_text_field( $_POST['status'] ?? '' ),
				'priority'    => sanitize_text_field( $_POST['priority'] ?? '' ),
				'assigned_to' => sanitize_text_field( $_POST['assigned_to'] ?? '' ),
				'solution'    => $_POST['solution'] ?? '',
			) );
			echo '<script>window.location.href=' . wp_json_encode( admin_url( 'admin.php?page=et-problems&view=' . $pid . '&saved=1' ) ) . ';</script>';
			return;
		}

		if ( ! empty( $_GET['view'] ) ) {
			$this->render_problem_detail( intval( $_GET['view'] ) );
			return;
		}

		$args = array(
			'search'        => sanitize_text_field( $_GET['s'] ?? '' ),
			'employee_id'   => intval( $_GET['employee_id'] ?? 0 ),
			'department_id' => intval( $_GET['department_id'] ?? 0 ),
			'priority'      => sanitize_text_field( $_GET['priority'] ?? '' ),
			'status'        => sanitize_text_field( $_GET['status'] ?? '' ),
			'date_from'     => sanitize_text_field( $_GET['date_from'] ?? '' ),
			'date_to'       => sanitize_text_field( $_GET['date_to'] ?? '' ),
			'page'          => max( 1, intval( $_GET['paged'] ?? 1 ) ),
			'per_page'      => 20,
		);
		$result = ET_Problems::query( $args );
		$departments = ET_Departments::all();
		$base_url = remove_query_arg( 'paged' );

		echo '<div class="wrap et-wrap">';
		echo '<h1 class="et-h1">المشاكل</h1>';
		echo '<p class="et-sub">متابعة المشاكل المُبلَّغ عنها، حالتها، والمسؤول عن حلها.</p>';

		echo '<form method="get" class="et-filters">';
		echo '<input type="hidden" name="page" value="et-problems" />';
		echo '<div><label>بحث</label><input type="text" name="s" value="' . esc_attr( $args['search'] ) . '" placeholder="عنوان أو وصف المشكلة"></div>';
		echo '<div><label>القسم</label><select name="department_id"><option value="">الكل</option>';
		foreach ( $departments as $d ) echo '<option value="' . intval( $d->id ) . '" ' . selected( $args['department_id'], $d->id, false ) . '>' . esc_html( $d->name ) . '</option>';
		echo '</select></div>';
		echo '<div><label>الأولوية</label><select name="priority"><option value="">الكل</option>';
		foreach ( ET_Problems::PRIORITIES as $p ) echo '<option value="' . esc_attr( $p ) . '" ' . selected( $args['priority'], $p, false ) . '>' . esc_html( ET_Problems::priority_label( $p ) ) . '</option>';
		echo '</select></div>';
		echo '<div><label>الحالة</label><select name="status"><option value="">الكل</option>';
		foreach ( ET_Problems::STATUSES as $s ) echo '<option value="' . esc_attr( $s ) . '" ' . selected( $args['status'], $s, false ) . '>' . esc_html( ET_Problems::status_label( $s ) ) . '</option>';
		echo '</select></div>';
		echo '<div><label>من تاريخ</label><input type="date" name="date_from" value="' . esc_attr( $args['date_from'] ) . '"></div>';
		echo '<div><label>إلى تاريخ</label><input type="date" name="date_to" value="' . esc_attr( $args['date_to'] ) . '"></div>';
		echo '<div><button type="submit" class="button">تصفية</button></div>';
		echo '</form>';

		echo '<div class="et-panel">';
		if ( empty( $result['items'] ) ) {
			echo '<div class="et-empty">لا توجد مشاكل مطابقة.</div>';
		} else {
			echo '<table class="et-table"><thead><tr><th>#</th><th>الموظف</th><th>القسم</th><th>العنوان</th><th>الأولوية</th><th>الحالة</th><th>التاريخ</th><th></th></tr></thead><tbody>';
			foreach ( $result['items'] as $p ) {
				$view_url = admin_url( 'admin.php?page=et-problems&view=' . $p->id );
				echo '<tr>';
				echo '<td>#' . intval( $p->id ) . '</td>';
				echo '<td>' . esc_html( $p->employee_name ) . '</td>';
				echo '<td>' . esc_html( $p->department_name ?: '—' ) . '</td>';
				echo '<td>' . esc_html( mb_substr( $p->title, 0, 45 ) ) . '</td>';
				echo '<td>' . $this->badge_priority( $p->priority ) . '</td>';
				echo '<td>' . $this->badge_status( $p->status ) . '</td>';
				echo '<td>' . esc_html( mysql2date( 'Y-m-d', $p->created_at ) ) . '</td>';
				echo '<td><a href="' . esc_url( $view_url ) . '">عرض ‹</a></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
			$this->pagination( $args['page'], $result['pages'], $base_url );
		}
		echo '</div></div>';
	}

	private function render_problem_detail( $id ) {
		$p = ET_Problems::get( $id );
		echo '<div class="wrap et-wrap">';
		echo '<a class="et-back-link" href="' . esc_url( admin_url( 'admin.php?page=et-problems' ) ) . '">‹ رجوع لكل المشاكل</a>';
		if ( ! $p ) { echo '<div class="et-empty">المشكلة غير موجودة.</div></div>'; return; }

		if ( ! empty( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success"><p>تم حفظ التغييرات.</p></div>';
		}

		$employee = ET_Employees::get( $p->employee_id );
		$dept = $p->department_id ? ET_Departments::get( $p->department_id ) : null;

		echo '<h1 class="et-h1">المشكلة #' . intval( $p->id ) . '</h1>';

		echo '<div class="et-panel">';
		echo '<div class="et-detail-grid">';
		echo '<div class="et-detail-item"><label>الموظف</label><div class="val">' . esc_html( $employee->name ?? '—' ) . '</div></div>';
		echo '<div class="et-detail-item"><label>القسم</label><div class="val">' . esc_html( $dept->name ?? '—' ) . '</div></div>';
		echo '<div class="et-detail-item"><label>التاريخ</label><div class="val">' . esc_html( mysql2date( 'Y-m-d', $p->created_at ) ) . '</div></div>';
		echo '<div class="et-detail-item"><label>الحالة الحالية</label><div class="val">' . $this->badge_status( $p->status ) . ' &nbsp; ' . $this->badge_priority( $p->priority ) . '</div></div>';
		echo '</div>';
		echo '<div class="et-detail-item" style="margin-bottom:6px;"><label>وصف المشكلة</label><div class="val">' . esc_html( $p->description ?: '—' ) . '</div></div>';
		echo '<div class="et-detail-item" style="margin-bottom:6px;"><label>التأثير</label><div class="val">' . esc_html( $p->impact ?: '—' ) . '</div></div>';
		echo '</div>';

		echo '<div class="et-panel">';
		echo '<h2>تحديث المشكلة</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="update_problem" /><input type="hidden" name="problem_id" value="' . intval( $p->id ) . '" />';
		echo '<div class="et-form-grid">';
		echo '<div><label>الحالة</label><select name="status">';
		foreach ( ET_Problems::STATUSES as $s ) echo '<option value="' . esc_attr( $s ) . '" ' . selected( $p->status, $s, false ) . '>' . esc_html( ET_Problems::status_label( $s ) ) . '</option>';
		echo '</select></div>';
		echo '<div><label>الأولوية</label><select name="priority">';
		foreach ( ET_Problems::PRIORITIES as $pr ) echo '<option value="' . esc_attr( $pr ) . '" ' . selected( $p->priority, $pr, false ) . '>' . esc_html( ET_Problems::priority_label( $pr ) ) . '</option>';
		echo '</select></div>';
		echo '<div><label>المسؤول</label><input type="text" name="assigned_to" value="' . esc_attr( $p->assigned_to ) . '" placeholder="اسم المسؤول عن الحل"></div>';
		echo '<div class="full"><label>الحل / ملاحظات</label><textarea name="solution" rows="3">' . esc_textarea( $p->solution ) . '</textarea></div>';
		echo '</div>';
		echo '<p style="margin-top:14px;"><button type="submit" class="button button-primary">حفظ التغييرات</button></p>';
		echo '</form>';
		echo '</div>';

		$history = ET_Problems::history( $p->id );
		echo '<div class="et-panel">';
		echo '<h2>سجل المشكلة (Timeline)</h2>';
		echo '<div class="et-timeline">';
		foreach ( $history as $h ) {
			echo '<div class="et-timeline-item">';
			echo '<div class="meta">' . esc_html( mysql2date( 'Y-m-d H:i', $h->created_at ) ) . '</div>';
			echo '<div class="notes">' . esc_html( $h->notes ) . '</div>';
			echo '</div>';
		}
		echo '</div></div>';

		echo '</div>';
	}

	/* ---------------------------------------------------------------
	   الإعدادات
	--------------------------------------------------------------- */
	public function page_settings() {
		$this->guard();
		$notice = '';

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'save_settings' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			ET_Settings::update( array(
				'system_name'             => sanitize_text_field( $_POST['system_name'] ?? 'متابعة' ),
				'end_of_day_time'         => sanitize_text_field( $_POST['end_of_day_time'] ?? '15:00' ),
				'reminder_time'           => et_normalize_hhmm( $_POST['reminder_time'] ?? '' ) ?: '13:30',
				'evening_reminder_time'   => et_normalize_hhmm( $_POST['evening_reminder_time'] ?? '' ),
				'edit_window_minutes'     => max( 0, intval( $_POST['edit_window_minutes'] ?? 120 ) ),
				'allow_multiple_updates'  => isset( $_POST['allow_multiple_updates'] ) ? 1 : 0,
				'employee_session_hours'  => max( 1, intval( $_POST['employee_session_hours'] ?? 12 ) ),
				'show_gamification'       => isset( $_POST['show_gamification'] ) ? 1 : 0,
				'max_upload_size_mb'      => max( 1, intval( $_POST['max_upload_size_mb'] ?? 10 ) ),
				'delete_data_on_uninstall'=> isset( $_POST['delete_data_on_uninstall'] ) ? 1 : 0,
				'whatsapp_notify_enabled'  => isset( $_POST['whatsapp_notify_enabled'] ) ? 1 : 0,
				'whatsapp_admin_phone'     => sanitize_text_field( $_POST['whatsapp_admin_phone'] ?? '' ),
				'whatsapp_phone_number_id' => sanitize_text_field( $_POST['whatsapp_phone_number_id'] ?? '' ),
				'whatsapp_access_token'    => sanitize_text_field( $_POST['whatsapp_access_token'] ?? '' ),
				'whatsapp_template_name'   => sanitize_text_field( $_POST['whatsapp_template_name'] ?? '' ),
				'whatsapp_template_lang'   => sanitize_text_field( $_POST['whatsapp_template_lang'] ?? '' ),
				'email_notify_enabled'    => isset( $_POST['email_notify_enabled'] ) ? 1 : 0,
				'email_notify_address'    => sanitize_email( $_POST['email_notify_address'] ?? '' ),
				'email_notify_subject'    => sanitize_text_field( $_POST['email_notify_subject'] ?? '' ),
				'employee_reminder_enabled' => isset( $_POST['employee_reminder_enabled'] ) ? 1 : 0,
				'employee_reminder_subject' => sanitize_text_field( $_POST['employee_reminder_subject'] ?? '' ),
				'task_reminder_enabled'   => isset( $_POST['task_reminder_enabled'] ) ? 1 : 0,
				'task_reminder_time'      => et_normalize_hhmm( $_POST['task_reminder_time'] ?? '' ) ?: '08:00',
				'task_reminder_subject'   => sanitize_text_field( $_POST['task_reminder_subject'] ?? '' ),
				'admin_access_code'       => sanitize_text_field( $_POST['admin_access_code'] ?? '' ),
				'leave_annual_base_days'  => max( 0, (float) ( $_POST['leave_annual_base_days'] ?? 21 ) ),
				'leave_monthly_accrual'   => max( 0, (float) ( $_POST['leave_monthly_accrual'] ?? 2.5 ) ),
			) );
			$notice = '<div class="notice notice-success"><p>تم حفظ الإعدادات.</p></div>';
		}

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'test_whatsapp' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$diag = ET_WhatsApp::notify_admin( "🔔 رسالة تجريبية من نظام متابعة\nإذا وصلتك هذه الرسالة فالربط يعمل بنجاح.", true );

			if ( ! empty( $diag['ok'] ) ) {
				$notice = '<div class="notice notice-success"><p>تم الإرسال بنجاح عبر واتساب بزنس (HTTP ' . intval( $diag['code'] ) . '). تحقق من واتساب خلال لحظات.</p></div>';
			} else {
				$reason = ! empty( $diag['error'] )
					? esc_html( $diag['error'] )
					: 'رد ميتا (HTTP ' . intval( $diag['code'] ?? 0 ) . '): ' . esc_html( wp_strip_all_tags( (string) ( $diag['body'] ?? '' ) ) );
				$notice = '<div class="notice notice-error"><p><strong>فشل الإرسال.</strong><br>' . $reason . '</p></div>';
			}
		}

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'test_email' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$diag = ET_EmailNotify::notify_admin( "🔔 رسالة تجريبية من نظام متابعة\nإذا وصلتك هذه الرسالة فالربط يعمل بنجاح.", true );

			if ( ! empty( $diag['ok'] ) ) {
				$notice = '<div class="notice notice-success"><p>تم إرسال البريد بنجاح إلى ' . esc_html( $diag['to'] ) . '. تحقق من صندوق الوارد (وملف السبام).</p></div>';
			} else {
				$notice = '<div class="notice notice-error"><p><strong>فشل إرسال البريد.</strong><br>' . esc_html( $diag['error'] ?? 'خطأ غير معروف.' ) . '</p></div>';
			}
		}

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'test_employee_reminder' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$emp_id = intval( $_POST['test_employee_id'] ?? 0 );
			$emp    = $emp_id ? ET_Employees::get( $emp_id ) : null;

			if ( ! $emp ) {
				$notice = '<div class="notice notice-error"><p>الرجاء اختيار موظف من القائمة.</p></div>';
			} elseif ( empty( $emp->email ) || ! is_email( $emp->email ) ) {
				$notice = '<div class="notice notice-error"><p><strong>فشل الإرسال.</strong><br>الموظف "' . esc_html( $emp->name ) . '" لا يملك بريدًا إلكترونيًا صحيحًا مسجّلاً في ملفه. عدّل ملفه من صفحة الموظفين وأضف بريده أولاً.</p></div>';
			} else {
				$reminder_settings = ET_Settings::get();
				$subject = trim( $reminder_settings['employee_reminder_subject'] ?? '' );
				if ( empty( $subject ) ) $subject = 'تذكير: لم يصلنا تحديثك اليومي';

				$diag = ET_EmailNotify::send(
					$emp->email,
					$subject,
					'مرحبًا ' . $emp->name . "،\n\nهذه رسالة تذكير تجريبية للتأكد من وصول التذكيرات إلى بريدك.\n\nشكرًا لتعاونك.",
					true
				);

				if ( ! empty( $diag['ok'] ) ) {
					$notice = '<div class="notice notice-success"><p>تم إرسال بريد تجريبي بنجاح إلى ' . esc_html( $emp->email ) . ' (بريد ' . esc_html( $emp->name ) . '). تحقق من صندوق الوارد وملف السبام عنده.</p></div>';
				} else {
					$notice = '<div class="notice notice-error"><p><strong>فشل الإرسال إلى ' . esc_html( $emp->email ) . '.</strong><br>' . esc_html( $diag['error'] ?? 'خطأ غير معروف.' ) . '</p></div>';
				}
			}
		}

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'run_reminder_now' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$reminder_settings = ET_Settings::get();

			if ( empty( $reminder_settings['employee_reminder_enabled'] ) ) {
				$notice = '<div class="notice notice-error"><p><strong>لم يتم التشغيل.</strong><br>خيار "تفعيل تذكير الموظفين" غير مفعّل حاليًا. فعّله واحفظ أولاً.</p></div>';
			} else {
				$not_submitted = ET_Updates::not_submitted_today(); // بدون فلترة فترة، لعرض تشخيص شامل
				if ( empty( $not_submitted ) ) {
					$notice = '<div class="notice notice-info"><p>لا يوجد حاليًا أي موظف نشط لم يرسل تحديثه اليوم — لذلك لا يوجد من يُرسل له تذكير. (هذا سلوك متوقع لو الجميع رفع تحديثه، وليس خللاً)</p></div>';
				} else {
					$results = et_send_employee_reminders( $not_submitted, $reminder_settings['employee_reminder_subject'] ?? '' );

					$rows = '';
					$fail_count = 0;
					foreach ( $results as $r ) {
						if ( $r['ok'] ) {
							$rows .= '<li style="color:#0a7d2c;">✅ ' . esc_html( $r['name'] ) . ' (' . esc_html( $r['email'] ?: '—' ) . ')</li>';
						} else {
							$fail_count++;
							$rows .= '<li style="color:#a00;">❌ ' . esc_html( $r['name'] ) . ( $r['email'] ? ' (' . esc_html( $r['email'] ) . ')' : '' ) . ' — ' . esc_html( $r['error'] ?? 'خطأ غير معروف' ) . '</li>';
						}
					}

					$class = $fail_count > 0 ? 'notice-warning' : 'notice-success';
					$notice = '<div class="notice ' . $class . '"><p><strong>تم تشغيل فحص التذكير الآن.</strong> عدد الموظفين الذين لم يرسلوا تحديثهم: ' . count( $results ) . '، منهم ' . $fail_count . ' فشل إرسال التذكير لهم.</p><ul style="margin-right:16px;">' . $rows . '</ul></div>';
				}
			}
		}

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'run_task_reminder_now' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$task_reminder_settings = ET_Settings::get();

			if ( empty( $task_reminder_settings['task_reminder_enabled'] ) ) {
				$notice = '<div class="notice notice-error"><p><strong>لم يتم التشغيل.</strong><br>خيار "تفعيل تذكير المهام المتأخرة" غير مفعّل حاليًا. فعّله واحفظ أولاً.</p></div>';
			} else {
				$yesterday = date( 'Y-m-d', strtotime( '-1 day', current_time( 'timestamp' ) ) );
				$grouped   = ET_WeeklyTasks::incomplete_by_employee_as_of( $yesterday );
				if ( empty( $grouped ) ) {
					$notice = '<div class="notice notice-info"><p>لا يوجد حاليًا أي مهمة مستحقة (أمس أو قبله) لم تُنجز بعد — لذلك لا يوجد من يُرسل له تذكير. (سلوك متوقع لو الجميع أنجز مهامه، وليس خللاً)</p></div>';
				} else {
					$results = et_send_task_reminders( $grouped, $task_reminder_settings['task_reminder_subject'] ?? '' );

					$rows = '';
					$fail_count = 0;
					foreach ( $results as $r ) {
						if ( $r['ok'] ) {
							$rows .= '<li style="color:#0a7d2c;">✅ ' . esc_html( $r['name'] ) . ' (' . esc_html( $r['email'] ?: '—' ) . ') — ' . (int) $r['tasks_count'] . ' مهمة</li>';
						} else {
							$fail_count++;
							$rows .= '<li style="color:#a00;">❌ ' . esc_html( $r['name'] ) . ( $r['email'] ? ' (' . esc_html( $r['email'] ) . ')' : '' ) . ' — ' . esc_html( $r['error'] ?? 'خطأ غير معروف' ) . '</li>';
						}
					}

					$class = $fail_count > 0 ? 'notice-warning' : 'notice-success';
					$notice = '<div class="notice ' . $class . '"><p><strong>تم تشغيل فحص مهام الأمس الآن.</strong> عدد الموظفين الذين لديهم مهام متأخرة من أمس: ' . count( $results ) . '، منهم ' . $fail_count . ' فشل إرسال التذكير لهم.</p><ul style="margin-right:16px;">' . $rows . '</ul></div>';
				}
			}
		}

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'test_task_reminder' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			$emp_id = intval( $_POST['test_task_employee_id'] ?? 0 );
			$emp    = $emp_id ? ET_Employees::get( $emp_id ) : null;

			if ( ! $emp ) {
				$notice = '<div class="notice notice-error"><p>الرجاء اختيار موظف من القائمة.</p></div>';
			} elseif ( empty( $emp->email ) || ! is_email( $emp->email ) ) {
				$notice = '<div class="notice notice-error"><p><strong>فشل الإرسال.</strong><br>الموظف "' . esc_html( $emp->name ) . '" لا يملك بريدًا إلكترونيًا صحيحًا مسجّلاً في ملفه. عدّل ملفه من صفحة الموظفين وأضف بريده أولاً.</p></div>';
			} else {
				$task_reminder_settings = ET_Settings::get();
				$subject = trim( $task_reminder_settings['task_reminder_subject'] ?? '' );
				if ( empty( $subject ) ) $subject = 'تذكير: لديك مهام لم تُنجز من يوم أمس';

				$diag = ET_EmailNotify::send(
					$emp->email,
					$subject,
					'مرحبًا ' . $emp->name . "،\n\nهذه رسالة تذكير تجريبية للتأكد من وصول تذكير مهام الأمس إلى بريدك (بدون قائمة مهام فعلية — اختبار توصيل فقط).\n\nشكرًا لتعاونك.",
					true
				);

				if ( ! empty( $diag['ok'] ) ) {
					$notice = '<div class="notice notice-success"><p>تم إرسال بريد تجريبي بنجاح إلى ' . esc_html( $emp->email ) . ' (بريد ' . esc_html( $emp->name ) . '). تحقق من صندوق الوارد وملف السبام عنده.</p></div>';
				} else {
					$notice = '<div class="notice notice-error"><p><strong>فشل الإرسال إلى ' . esc_html( $emp->email ) . '.</strong><br>' . esc_html( $diag['error'] ?? 'خطأ غير معروف' ) . '</p></div>';
				}
			}
		}

		if ( ! empty( $_POST['et_action'] ) && $_POST['et_action'] === 'rotate_cron_key' && check_admin_referer( 'et_admin_action', 'et_nonce' ) ) {
			ET_Security::rotate_cron_secret();
			$notice = '<div class="notice notice-success"><p>تم توليد رابط كرون خارجي جديد. حدّث الرابط في خدمة الكرون الخارجية (أو الاستضافة) بالرابط الجديد بالأسفل — الرابط القديم لن يعمل بعد الآن.</p></div>';
		}

		$s = ET_Settings::get();

		echo '<div class="wrap et-wrap">';
		echo $notice;
		echo '<h1 class="et-h1">إعدادات النظام</h1>';
		echo '<p class="et-sub">إعدادات المرحلة الأولى (Phase 1). ستُضاف إعدادات Email والذكاء الاصطناعي مع المراحل القادمة.</p>';

		echo '<div class="et-panel">';
		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_settings" />';
		echo '<div class="et-form-grid">';

		foreach ( array( 'whatsapp_admin_phone', 'whatsapp_phone_number_id', 'whatsapp_access_token', 'whatsapp_template_name', 'whatsapp_template_lang','email_notify_address', 'email_notify_subject', 'employee_reminder_subject', 'task_reminder_time', 'task_reminder_subject', 'admin_access_code' ) as $field ) {
			echo '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $s[ $field ] ) . '" />';
		}
		if ( $s['whatsapp_notify_enabled'] ) echo '<input type="hidden" name="whatsapp_notify_enabled" value="1" />';
		if ( $s['email_notify_enabled'] ) echo '<input type="hidden" name="email_notify_enabled" value="1" />';
		if ( $s['employee_reminder_enabled'] ) echo '<input type="hidden" name="employee_reminder_enabled" value="1" />';
		if ( $s['task_reminder_enabled'] ) echo '<input type="hidden" name="task_reminder_enabled" value="1" />';

		echo '<div><label>اسم النظام</label><input type="text" name="system_name" value="' . esc_attr( $s['system_name'] ) . '"></div>';
		echo '<div><label>وقت نهاية الدوام</label><input type="text" name="end_of_day_time" value="' . esc_attr( $s['end_of_day_time'] ) . '" placeholder="15:00"></div>';
		echo '<div><label>وقت تذكير الفترة الصباحية</label><input type="time" name="reminder_time" value="' . esc_attr( $s['reminder_time'] ) . '"></div>';
		echo '<div><label>وقت تذكير الفترة المسائية (اتركه فارغًا لتعطيل الفترة المسائية)</label><input type="time" name="evening_reminder_time" value="' . esc_attr( $s['evening_reminder_time'] ) . '"></div>';
		echo '<div><label>مدة تعديل التحديث (دقيقة)</label><input type="number" name="edit_window_minutes" value="' . esc_attr( $s['edit_window_minutes'] ) . '" min="0"></div>';
		echo '<div><label>مدة جلسة الموظف (ساعة)</label><input type="number" name="employee_session_hours" value="' . esc_attr( $s['employee_session_hours'] ) . '" min="1"></div>';
		echo '<div><label>أقصى حجم مرفق (ميجابايت)</label><input type="number" name="max_upload_size_mb" value="' . esc_attr( $s['max_upload_size_mb'] ) . '" min="1"></div>';
		echo '<div><label>الرصيد السنوي الأساسي للإجازة (يوم)</label><input type="number" step="0.5" name="leave_annual_base_days" value="' . esc_attr( $s['leave_annual_base_days'] ) . '" min="0"></div>';
		echo '<div><label>الرصيد المُضاف شهريًا للإجازة (يوم)</label><input type="number" step="0.1" name="leave_monthly_accrual" value="' . esc_attr( $s['leave_monthly_accrual'] ) . '" min="0"></div>';

		echo '<div class="full"><label><input type="checkbox" name="allow_multiple_updates" ' . checked( $s['allow_multiple_updates'], 1, false ) . '> السماح بأكثر من تحديث يوميًا لكل موظف</label></div>';
		echo '<div class="full"><label><input type="checkbox" name="show_gamification" ' . checked( $s['show_gamification'], 1, false ) . '> إظهار عناصر التحفيز البسيطة (أيام متتالية 🔥) للموظف</label></div>';
		echo '<div class="full"><label><input type="checkbox" name="delete_data_on_uninstall" ' . checked( $s['delete_data_on_uninstall'], 1, false ) . '> حذف جميع بيانات البلجن نهائيًا عند إزالته (Uninstall)</label>';
		echo '<p class="et-warn" style="margin-top:8px;">تحذير: تفعيل هذا الخيار سيؤدي لحذف كل الموظفين والتحديثات والمشاكل نهائيًا عند حذف البلجن من صفحة الإضافات — لا يمكن التراجع عنه.</p></div>';

		echo '</div>';
		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">حفظ الإعدادات</button></p>';
		echo '</form></div>';

		echo '<div class="et-panel" style="margin-top:20px;">';
		echo '<h2 style="margin-top:0;">إشعار واتساب فوري للإدارة (واتساب بزنس الرسمي — Meta Cloud API)</h2>';
		echo '<p class="et-sub">عند تفعيل هذا الخيار، تصل رسالة واتساب فورية لرقم الإدارة بمجرد أن يرسل أي موظف تحديثه اليومي، عبر واجهة واتساب بزنس الرسمية من ميتا (لا CallMeBot ولا أي وسيط خارجي آخر).</p>';
		echo '<ol style="margin:0 0 16px 0; padding-inline-start:20px; line-height:1.9;">';
		echo '<li>من <a href="https://business.facebook.com/wa/manage/phone-numbers/" target="_blank" rel="noopener">WhatsApp Manager</a> بحساب Meta Business الخاص بكم: انسخوا <strong>Phone Number ID</strong> للرقم المُرسِل، وضعوه بالحقل بالأسفل.</li>';
		echo '<li>من إعدادات النظام (Business Settings) ← "System Users": أنشئوا مستخدم نظام بصلاحية على أصل واتساب، وولّدوا منه <strong>Access Token دائم</strong> (لا يُستخدم التوكن المؤقت لأنه ينتهي خلال ساعات) — الصقوه بالحقل المخصص.</li>';
		echo '<li>من نفس WhatsApp Manager ← "Message Templates": أنشئوا قالبًا جديدًا (تصنيف Utility) بجسم رسالة يحتوي متغيرًا واحدًا فقط، مثلاً: <code dir="ltr">{{1}}</code>، وانتظروا اعتماده من ميتا (عادة دقائق إلى ساعات). أدخلوا اسم القالب ولغته بالضبط كما اعتُمد بالأسفل (مثال اللغة: <code dir="ltr">ar</code> أو <code dir="ltr">ar_SA</code>).</li>';
		echo '<li>أدخلوا رقم واتساب الإدارة (المستلم) بصيغة دولية بدون علامة + أو أصفار في البداية (مثال: 9665xxxxxxxx).</li>';
		echo '</ol>';
		echo '<p class="et-warn" style="margin-top:0;">ملاحظة فنية مهمة: القالب المعتمد ضروري لأن واتساب بزنس الرسمي يرفض أي رسالة نصية عادية تُرسل للإدارة إن لم تكن قد راسلت الرقم خلال آخر 24 ساعة — بينما القالب المعتمد يصل في أي وقت، وهذا هو المطلوب لإشعار يومي متكرر تلقائيًا.</p>';

		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_settings" />';

		// إبقاء بقية الإعدادات كما هي عند حفظ هذا النموذج المنفصل
		foreach ( array( 'system_name', 'end_of_day_time', 'reminder_time', 'evening_reminder_time', 'edit_window_minutes', 'employee_session_hours', 'max_upload_size_mb', 'email_notify_address', 'email_notify_subject', 'employee_reminder_subject', 'task_reminder_time', 'task_reminder_subject', 'admin_access_code' ) as $field ) {
			echo '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $s[ $field ] ) . '" />';
		}
		if ( $s['allow_multiple_updates'] ) echo '<input type="hidden" name="allow_multiple_updates" value="1" />';
		if ( $s['show_gamification'] ) echo '<input type="hidden" name="show_gamification" value="1" />';
		if ( $s['delete_data_on_uninstall'] ) echo '<input type="hidden" name="delete_data_on_uninstall" value="1" />';
		if ( $s['email_notify_enabled'] ) echo '<input type="hidden" name="email_notify_enabled" value="1" />';
		if ( $s['employee_reminder_enabled'] ) echo '<input type="hidden" name="employee_reminder_enabled" value="1" />';
		if ( $s['task_reminder_enabled'] ) echo '<input type="hidden" name="task_reminder_enabled" value="1" />';

		echo '<div class="et-form-grid">';
		echo '<div class="full"><label><input type="checkbox" name="whatsapp_notify_enabled" ' . checked( $s['whatsapp_notify_enabled'], 1, false ) . '> تفعيل إشعار واتساب الفوري للإدارة عند رفع أي موظف تحديثه</label></div>';
		echo '<div><label>رقم واتساب الإدارة المستلم (دولي، بدون +)</label><input type="text" name="whatsapp_admin_phone" value="' . esc_attr( $s['whatsapp_admin_phone'] ) . '" placeholder="9665xxxxxxxx"></div>';
		echo '<div><label>Phone Number ID (رقم واتساب البزنس المُرسِل)</label><input type="text" name="whatsapp_phone_number_id" value="' . esc_attr( $s['whatsapp_phone_number_id'] ) . '" placeholder="1029384756xxxxx" autocomplete="off"></div>';
		echo '<div><label>Access Token الدائم</label><input type="text" name="whatsapp_access_token" value="' . esc_attr( $s['whatsapp_access_token'] ) . '" placeholder="EAAG..." autocomplete="off"></div>';
		echo '<div><label>اسم القالب المعتمد (Template Name)</label><input type="text" name="whatsapp_template_name" value="' . esc_attr( $s['whatsapp_template_name'] ) . '" placeholder="admin_notify"></div>';
		echo '<div><label>لغة القالب المعتمد (Language Code)</label><input type="text" name="whatsapp_template_lang" value="' . esc_attr( $s['whatsapp_template_lang'] ) . '" placeholder="ar_SA"></div>';
		echo '</div>';

		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">حفظ إعدادات واتساب</button></p>';
		echo '</form>';

		echo '<form method="post" style="margin-top:8px;">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="test_whatsapp" />';
		echo '<button type="submit" class="button">إرسال رسالة تجريبية الآن</button>';
		echo '</form>';

		echo '</div>';

		echo '<div class="et-panel" style="margin-top:20px;">';
		echo '<h2 style="margin-top:0;">إشعار بريد إلكتروني فوري للإدارة</h2>';
		echo '<p class="et-sub">عند تفعيل هذا الخيار، يصل بريد إلكتروني فوري للعنوان المحدد بمجرد أن يرسل أي موظف تحديثه اليومي. يعتمد الإرسال على إعدادات البريد في الموقع (wp_mail) — إذا كان استضافتك تمنع الإرسال الافتراضي عبر PHP، يُنصح بتثبيت بلجن SMTP (مثل WP Mail SMTP) وربطه بحساب بريد فعلي.</p>';

		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_settings" />';

		foreach ( array( 'system_name', 'end_of_day_time', 'reminder_time', 'evening_reminder_time', 'edit_window_minutes', 'employee_session_hours', 'max_upload_size_mb', 'whatsapp_admin_phone', 'whatsapp_phone_number_id', 'whatsapp_access_token', 'whatsapp_template_name', 'whatsapp_template_lang','employee_reminder_subject', 'task_reminder_time', 'task_reminder_subject', 'admin_access_code' ) as $field ) {
			echo '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $s[ $field ] ) . '" />';
		}
		if ( $s['allow_multiple_updates'] ) echo '<input type="hidden" name="allow_multiple_updates" value="1" />';
		if ( $s['show_gamification'] ) echo '<input type="hidden" name="show_gamification" value="1" />';
		if ( $s['delete_data_on_uninstall'] ) echo '<input type="hidden" name="delete_data_on_uninstall" value="1" />';
		if ( $s['whatsapp_notify_enabled'] ) echo '<input type="hidden" name="whatsapp_notify_enabled" value="1" />';
		if ( $s['employee_reminder_enabled'] ) echo '<input type="hidden" name="employee_reminder_enabled" value="1" />';
		if ( $s['task_reminder_enabled'] ) echo '<input type="hidden" name="task_reminder_enabled" value="1" />';

		echo '<div class="et-form-grid">';
		echo '<div class="full"><label><input type="checkbox" name="email_notify_enabled" ' . checked( $s['email_notify_enabled'], 1, false ) . '> تفعيل إشعار البريد الإلكتروني الفوري للإدارة عند رفع أي موظف تحديثه</label></div>';
		echo '<div><label>البريد الإلكتروني للإدارة</label><input type="email" name="email_notify_address" value="' . esc_attr( $s['email_notify_address'] ) . '" placeholder="admin@example.com"></div>';
		echo '<div><label>عنوان الرسالة (Subject)</label><input type="text" name="email_notify_subject" value="' . esc_attr( $s['email_notify_subject'] ) . '"></div>';
		echo '</div>';

		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">حفظ إعدادات البريد</button></p>';
		echo '</form>';

		echo '<form method="post" style="margin-top:8px;">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="test_email" />';
		echo '<button type="submit" class="button">إرسال بريد تجريبي الآن</button>';
		echo '</form>';

		echo '</div>';

		echo '<div class="et-panel" style="margin-top:20px;">';
		echo '<h2 style="margin-top:0;">تذكير الموظفين الذين لم يرسلوا تحديثهم</h2>';
		echo '<p class="et-sub">عند تفعيل هذا الخيار، يُرسل بريد تذكير تلقائي إلى كل موظف لم يرسل تحديثه اليومي بعد، وذلك عند وصول "وقت التذكير اليومي" المحدد أعلاه في إعدادات النظام العامة (الحقل: وقت التذكير اليومي). يعتمد التذكير على البريد الإلكتروني المسجّل لكل موظف في ملفه الشخصي — تأكد أن كل موظف لديه بريد إلكتروني صحيح.</p>';

		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_settings" />';

		foreach ( array( 'system_name', 'end_of_day_time', 'reminder_time', 'evening_reminder_time', 'edit_window_minutes', 'employee_session_hours', 'max_upload_size_mb', 'whatsapp_admin_phone', 'whatsapp_phone_number_id', 'whatsapp_access_token', 'whatsapp_template_name', 'whatsapp_template_lang','email_notify_address', 'email_notify_subject', 'task_reminder_time', 'task_reminder_subject', 'admin_access_code' ) as $field ) {
			echo '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $s[ $field ] ) . '" />';
		}
		if ( $s['allow_multiple_updates'] ) echo '<input type="hidden" name="allow_multiple_updates" value="1" />';
		if ( $s['show_gamification'] ) echo '<input type="hidden" name="show_gamification" value="1" />';
		if ( $s['delete_data_on_uninstall'] ) echo '<input type="hidden" name="delete_data_on_uninstall" value="1" />';
		if ( $s['whatsapp_notify_enabled'] ) echo '<input type="hidden" name="whatsapp_notify_enabled" value="1" />';
		if ( $s['email_notify_enabled'] ) echo '<input type="hidden" name="email_notify_enabled" value="1" />';
		if ( $s['task_reminder_enabled'] ) echo '<input type="hidden" name="task_reminder_enabled" value="1" />';

		echo '<div class="et-form-grid">';
		echo '<div class="full"><label><input type="checkbox" name="employee_reminder_enabled" ' . checked( $s['employee_reminder_enabled'], 1, false ) . '> تفعيل تذكير الموظفين عبر البريد الإلكتروني عند عدم إرسال التحديث اليومي</label></div>';
		echo '<div><label>عنوان رسالة التذكير (Subject)</label><input type="text" name="employee_reminder_subject" value="' . esc_attr( $s['employee_reminder_subject'] ) . '"></div>';
		echo '</div>';

		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">حفظ إعدادات التذكير</button></p>';
		echo '</form>';

		echo '<form method="post" style="margin-top:8px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="test_employee_reminder" />';
		echo '<label style="margin:0;">اختبر التذكير على موظف: </label>';
		echo '<select name="test_employee_id">';
		echo '<option value="">— اختر موظفًا —</option>';
		foreach ( ET_Employees::all() as $emp_row ) {
			$label = $emp_row->name . ( ! empty( $emp_row->email ) ? ' (' . $emp_row->email . ')' : ' — بلا بريد إلكتروني!' );
			echo '<option value="' . esc_attr( $emp_row->id ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<button type="submit" class="button">إرسال تذكير تجريبي الآن</button>';
		echo '</form>';
		echo '<p class="et-sub" style="margin-top:6px;">هذا الاختبار يرسل فورًا بغض النظر عن الوقت أو الفترة المحددة، ويعرض سبب الفشل الحقيقي إن وجد — استخدمه للتأكد من صحة بريد الموظف قبل انتظار وقت التذكير الفعلي.</p>';

		echo '<form method="post" style="margin-top:12px;">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="run_reminder_now" />';
		echo '<button type="submit" class="button button-secondary">تشغيل فحص التذكير الآن لكل الموظفين المتأخرين</button>';
		echo '</form>';
		echo '<p class="et-sub" style="margin-top:6px;">هذا الزر يشغّل بالضبط نفس المنطق الذي يشغّله الكرون التلقائي عند وصول الوقت — يفيدك للتأكد إن التذكير التلقائي شغّال فعليًا (بدل انتظار الوقت المحدد)، ويوريك قائمة كل موظف لم يرسل تحديثه اليوم مع حالة إرسال التذكير له.</p>';

		echo '<hr style="margin:20px 0; border:none; border-top:1px solid #ddd;">';
		echo '<h3 style="margin:0 0 8px;">تشخيص: هل التذكير التلقائي (بدون ضغط أي زر) شغّال فعلاً على هذا الموقع؟</h3>';

		$last_tick = (int) get_option( 'et_last_cron_tick', 0 );
		if ( ! $last_tick ) {
			echo '<div class="notice notice-error" style="margin:0 0 10px;"><p><strong>لم يُنفَّذ الفحص التلقائي ولا مرة واحدة بعد منذ تفعيل الإضافة.</strong> هذا يعني أن جدولة ووردبريس الداخلية (WP-Cron) لم تعمل بعد على هذا الموقع — استخدم الرابط الخارجي بالأسفل لضمان عمل التذكير.</p></div>';
		} else {
			$ago = time() - $last_tick;
			if ( $ago <= 20 * MINUTE_IN_SECONDS ) {
				echo '<div class="notice notice-success" style="margin:0 0 10px;"><p>✅ يعمل بشكل طبيعي — آخر فحص تلقائي كان منذ ' . esc_html( human_time_diff( $last_tick, time() ) ) . '.</p></div>';
			} elseif ( $ago <= 2 * HOUR_IN_SECONDS ) {
				echo '<div class="notice notice-warning" style="margin:0 0 10px;"><p>⚠️ آخر فحص تلقائي كان منذ ' . esc_html( human_time_diff( $last_tick, time() ) ) . ' — من المفترض أن يعمل كل 15 دقيقة. WP-Cron في ووردبريس "زائف": لا يعمل إلا عند زيارة أحد لصفحة بالموقع، فتوقف الزيارات يوقفه مؤقتًا. لو استمر التأخر، استخدم الرابط الخارجي بالأسفل.</p></div>';
			} else {
				echo '<div class="notice notice-error" style="margin:0 0 10px;"><p><strong>❌ متوقف على الأغلب.</strong> آخر فحص تلقائي كان منذ ' . esc_html( human_time_diff( $last_tick, time() ) ) . ' فقط — أطول من المتوقع بكثير. الأرجح أن استضافتك تعطّل أو تُبطئ جدولة ووردبريس الداخلية. استخدم الرابط الخارجي بالأسفل لضمان وصول التذكير 100%.</p></div>';
			}
		}

		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			echo '<div class="notice notice-error" style="margin:0 0 10px;"><p><strong>ملاحظة مؤكدة:</strong> ملف wp-config.php في هذا الموقع يحتوي <code>DISABLE_WP_CRON</code> مفعّلاً — أي أن جدولة ووردبريس الداخلية معطّلة تمامًا عمدًا (شائع في استضافات الأداء العالي)، والتذكير التلقائي <u>لن يعمل إطلاقًا</u> إلا عبر الرابط الخارجي بالأسفل أو كرون حقيقي بالاستضافة.</p></div>';
		}

		$cron_url = add_query_arg( 'key', ET_Security::get_cron_secret(), rest_url( 'employee-tracker/v1/cron/tick' ) );
		echo '<div class="et-panel" style="background:#f6f7f7; margin:0 0 10px;">';
		echo '<p style="margin-top:0;"><strong>الحل المضمون 100%:</strong> أضف هذا الرابط لخدمة كرون خارجية مجانية مثل <a href="https://cron-job.org" target="_blank" rel="noopener">cron-job.org</a> أو EasyCron (أو كرون حقيقي في لوحة الاستضافة إن توفر)، واضبطها على استدعائه كل 15 دقيقة. هذا يضمن وصول التذكير حتى لو لم يزر أحد الموقع في وقت التذكير، وحتى لو كانت الاستضافة تعطّل WP-Cron الداخلي.</p>';
		echo '<input type="text" readonly onclick="this.select();" value="' . esc_attr( $cron_url ) . '" style="width:100%; direction:ltr; text-align:left; font-family:monospace; padding:8px; box-sizing:border-box;">';
		echo '<p class="et-sub" style="margin:6px 0 0;">هذا الرابط يحتوي رمزًا سريًا خاصًا بموقعك — لا تشاركه إلا مع خدمة الكرون التي تثق بها. لو تسرّب أو أردت تغييره لأي سبب، ولّد رابطًا جديدًا:</p>';
		echo '</div>';

		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="rotate_cron_key" />';
		echo '<button type="submit" class="button" onclick="return confirm(\'سيتوقف الرابط القديم عن العمل فورًا. متأكد؟\');">توليد رابط جديد (إبطال القديم)</button>';
		echo '</form>';

		echo '</div>';

		echo '<div class="et-panel" style="margin-top:20px;">';
		echo '<h2 style="margin-top:0;">تذكير المهام الأسبوعية المتأخرة من يوم أمس</h2>';
		echo '<p class="et-sub">عند تفعيل هذا الخيار، يُرسل بريد تذكير تلقائي إلى كل موظف كان لديه مهمة أسبوعية مُسندة له أمس ولم يُنجزها (أي لم تصل لحالة "قيد المراجعة" أو "مكتملة")، وذلك عند وصول الوقت المحدد أدناه. يُرسل التذكير مرة واحدة فقط يوميًا، ولا يُرسل إطلاقًا لو كان أمس يوم جمعة أو سبت (خارج أيام العمل).</p>';

		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_settings" />';

		foreach ( array( 'system_name', 'end_of_day_time', 'reminder_time', 'evening_reminder_time', 'edit_window_minutes', 'employee_session_hours', 'max_upload_size_mb', 'whatsapp_admin_phone', 'whatsapp_phone_number_id', 'whatsapp_access_token', 'whatsapp_template_name', 'whatsapp_template_lang','email_notify_address', 'email_notify_subject', 'employee_reminder_subject', 'admin_access_code' ) as $field ) {
			echo '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $s[ $field ] ) . '" />';
		}
		if ( $s['allow_multiple_updates'] ) echo '<input type="hidden" name="allow_multiple_updates" value="1" />';
		if ( $s['show_gamification'] ) echo '<input type="hidden" name="show_gamification" value="1" />';
		if ( $s['delete_data_on_uninstall'] ) echo '<input type="hidden" name="delete_data_on_uninstall" value="1" />';
		if ( $s['whatsapp_notify_enabled'] ) echo '<input type="hidden" name="whatsapp_notify_enabled" value="1" />';
		if ( $s['email_notify_enabled'] ) echo '<input type="hidden" name="email_notify_enabled" value="1" />';
		if ( $s['employee_reminder_enabled'] ) echo '<input type="hidden" name="employee_reminder_enabled" value="1" />';

		echo '<div class="et-form-grid">';
		echo '<div class="full"><label><input type="checkbox" name="task_reminder_enabled" ' . checked( $s['task_reminder_enabled'], 1, false ) . '> تفعيل تذكير المهام المتأخرة عبر البريد الإلكتروني</label></div>';
		echo '<div><label>وقت إرسال التذكير</label><input type="time" name="task_reminder_time" value="' . esc_attr( $s['task_reminder_time'] ) . '"></div>';
		echo '<div><label>عنوان رسالة التذكير (Subject)</label><input type="text" name="task_reminder_subject" value="' . esc_attr( $s['task_reminder_subject'] ) . '"></div>';
		echo '</div>';

		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">حفظ إعدادات تذكير المهام</button></p>';
		echo '</form>';

		echo '<form method="post" style="margin-top:8px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="test_task_reminder" />';
		echo '<label style="margin:0;">اختبر التذكير على موظف: </label>';
		echo '<select name="test_task_employee_id">';
		echo '<option value="">— اختر موظفًا —</option>';
		foreach ( ET_Employees::all() as $emp_row ) {
			$label = $emp_row->name . ( ! empty( $emp_row->email ) ? ' (' . $emp_row->email . ')' : ' — بلا بريد إلكتروني!' );
			echo '<option value="' . esc_attr( $emp_row->id ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<button type="submit" class="button">إرسال تذكير تجريبي الآن</button>';
		echo '</form>';
		echo '<p class="et-sub" style="margin-top:6px;">هذا الاختبار يرسل بريدًا تجريبيًا فوريًا (بدون قائمة مهام فعلية) للتأكد من صحة بريد الموظف فقط — لا يعتمد على وجود مهام متأخرة فعلية له.</p>';

		echo '<form method="post" style="margin-top:12px;">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="run_task_reminder_now" />';
		echo '<button type="submit" class="button button-secondary">تشغيل فحص مهام الأمس المتأخرة الآن لكل الموظفين</button>';
		echo '</form>';
		echo '<p class="et-sub" style="margin-top:6px;">هذا الزر يشغّل بالضبط نفس المنطق الذي يشغّله الكرون التلقائي عند وصول الوقت — يفيدك للتأكد إن تذكير المهام شغّال فعليًا، ويوريك قائمة كل موظف لديه مهام من أمس لم تُنجز مع حالة إرسال التذكير له. (يستخدم نفس تشخيص WP-Cron الظاهر في اللوحة أعلاه، فليس هناك حاجة لتكراره هنا.)</p>';

		echo '</div>';

		echo '<div class="et-panel" style="margin-top:20px;">';
		echo '<h2 style="margin-top:0;">تبويب "الإدارة" في صفحة الموظفين</h2>';
		echo '<p class="et-sub">حدّد رمزًا سريًا واحدًا هنا — أي شخص يدخل هذا الرمز من تبويب "الإدارة" في نفس صفحة الموظفين (بدون حساب ووردبريس) يقدر يشوف مهام كل الموظفين، يتابعها معهم بتعليقات ويغيّر حالتها، وينزّل مهام جديدة. اترك الحقل فارغًا لتعطيل هذا التبويب تمامًا.</p>';

		echo '<form method="post">';
		wp_nonce_field( 'et_admin_action', 'et_nonce' );
		echo '<input type="hidden" name="et_action" value="save_settings" />';

		foreach ( array( 'system_name', 'end_of_day_time', 'reminder_time', 'evening_reminder_time', 'edit_window_minutes', 'employee_session_hours', 'max_upload_size_mb', 'whatsapp_admin_phone', 'whatsapp_phone_number_id', 'whatsapp_access_token', 'whatsapp_template_name', 'whatsapp_template_lang','email_notify_address', 'email_notify_subject', 'employee_reminder_subject', 'task_reminder_time', 'task_reminder_subject' ) as $field ) {
			echo '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $s[ $field ] ) . '" />';
		}
		if ( $s['allow_multiple_updates'] ) echo '<input type="hidden" name="allow_multiple_updates" value="1" />';
		if ( $s['show_gamification'] ) echo '<input type="hidden" name="show_gamification" value="1" />';
		if ( $s['delete_data_on_uninstall'] ) echo '<input type="hidden" name="delete_data_on_uninstall" value="1" />';
		if ( $s['whatsapp_notify_enabled'] ) echo '<input type="hidden" name="whatsapp_notify_enabled" value="1" />';
		if ( $s['email_notify_enabled'] ) echo '<input type="hidden" name="email_notify_enabled" value="1" />';
		if ( $s['employee_reminder_enabled'] ) echo '<input type="hidden" name="employee_reminder_enabled" value="1" />';
		if ( $s['task_reminder_enabled'] ) echo '<input type="hidden" name="task_reminder_enabled" value="1" />';

		echo '<div class="et-form-grid">';
		echo '<div><label>الرمز السري لتبويب الإدارة</label><input type="text" name="admin_access_code" value="' . esc_attr( $s['admin_access_code'] ) . '" placeholder="مثال: ANT-2026-mgmt" autocomplete="off"></div>';
		echo '</div>';
		echo '<p class="et-sub" style="margin-top:4px;">هذا الرمز يحمي أمرين معًا: تبويب "🔐 دخول الإدارة" داخل صفحة الموظفين، <b>وأيضًا</b> صفحات لوحة "متابعة" هذه داخل ووردبريس نفسها (طبقة إضافية فوق تسجيل الدخول العادي). صفحة "الإعدادات" وحدها تبقى دائمًا بلا رمز حتى تقدر تُغيّره لو نسيته.</p>';

		if ( empty( $s['admin_access_code'] ) ) {
			echo '<p class="et-warn" style="margin-top:8px;">تبويب "الإدارة" ولوحة ووردبريس معطّلان حاليًا من طبقة الرمز الإضافية لأنه لا يوجد رمز مُحدَّد (تسجيل الدخول بحساب ووردبريس يبقى يعمل كالمعتاد).</p>';
		}

		echo '<p style="margin-top:16px;"><button type="submit" class="button button-primary">حفظ رمز الإدارة</button></p>';
		echo '</form>';

		echo '</div></div>';
	}

}

/* =========================================================================
   11) Activation / Deactivation / Uninstall
   ========================================================================= */
register_activation_hook( __FILE__, array( 'ET_Database', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ET_Database', 'deactivate' ) );

/** يُستدعى عند إزالة البلجن نهائيًا من صفحة الإضافات — يحذف البيانات فقط إذا فعّلت الإدارة الخيار صراحةً */
function et_plugin_uninstall() {
	// ملاحظة: عند استدعاء uninstall hook يكون هذا الملف محمّلاً بالفعل من WordPress،
	// لذا الكلاسات متوفرة دون الحاجة لإعادة تضمين الملف (تفاديًا لخطأ Cannot redeclare class).
	$settings = get_option( 'et_settings', array() );
	if ( ! empty( $settings['delete_data_on_uninstall'] ) && class_exists( 'ET_Database' ) ) {
		ET_Database::drop_all_tables();
	}
}
register_uninstall_hook( __FILE__, 'et_plugin_uninstall' );

/* =========================================================================
   11.5) جدولة كرون مخصصة (كل 15 دقيقة) لدقة أفضل في مطابقة وقت التذكير
   ========================================================================= */
add_filter( 'cron_schedules', function ( $schedules ) {
	$schedules['et_quarter_hour'] = array(
		'interval' => 15 * MINUTE_IN_SECONDS,
		'display'  => 'كل 15 دقيقة (متابعة الموظفين)',
	);
	return $schedules;
} );

/**
 * شبكة أمان: لو الموقع كان مفعّل عليه الإصدار القديم من الكرون (كل ساعة)، هذا الخطاف
 * يستبدله تلقائيًا بالجدول الجديد الأدق (كل 15 دقيقة) بدون الحاجة لإعادة تفعيل الإضافة.
 */
add_action( 'init', function () {
	$next  = wp_next_scheduled( 'et_daily_reminder_cron' );
	$event = $next ? wp_get_scheduled_event( 'et_daily_reminder_cron' ) : null;
	if ( $next && $event && $event->schedule !== 'et_quarter_hour' ) {
		wp_clear_scheduled_hook( 'et_daily_reminder_cron' );
		wp_schedule_event( time(), 'et_quarter_hour', 'et_daily_reminder_cron' );
	} elseif ( ! $next ) {
		wp_schedule_event( time(), 'et_quarter_hour', 'et_daily_reminder_cron' );
	}
} );

/**
 * يُطبّع أي نص وقت "ساعة:دقيقة" إلى صيغة HH:MM مُبطّنة بالأصفار (24 ساعة)، حتى لو أُدخل بصيغة
 * ناقصة مثل "8:0" أو "8:00" بدل "08:00". هذا يمنع عطلاً حقيقيًا: مقارنة السلاسل النصية مباشرة
 * ($now >= $time) تفشل بصمت وللأبد لو لم تكن الساعة مُبطّنة بصفر — لأن current_time('H:i') يرجع
 * دائمًا صيغة مُبطّنة ("09:15")، بينما "09:15" >= "8:00" تُقيَّم إلى false نصيًا رغم أن 9 صباحًا
 * بعد 8 صباحًا فعليًا (المقارنة تتم حرفًا بحرف: '0' أصغر من '8'). هذا بالضبط ما يحدث لو كتبت
 * الإدارة الوقت يدويًا بدون صفر بادئ — وهو احتمال حقيقي لحقلي "وقت التذكير الصباحي/المسائي" لأنهما
 * حقل نصي حر لا منتقي وقت (بخلاف حقل تذكير المهام الذي يستخدم <input type="time"> فيُبطَّن تلقائيًا
 * من المتصفح). تُطبَّق هنا عند كل قراءة (لا فقط عند الحفظ) حتى تُصلح فورًا أي قيمة قديمة محفوظة
 * بصيغة ناقصة أصلاً بقاعدة البيانات، دون انتظار إعادة حفظ الإعدادات.
 * ترجع '' لو تعذّر تفسير النص كوقت صالح (مثل حقل فارغ لتعطيل الفترة المسائية عمدًا).
 */
function et_normalize_hhmm( $raw ) {
	$raw = trim( (string) $raw );
	if ( $raw === '' ) return '';
	if ( ! preg_match( '/^(\d{1,2}):(\d{1,2})/', $raw, $m ) ) return '';
	$h = max( 0, min( 23, (int) $m[1] ) );
	$i = max( 0, min( 59, (int) $m[2] ) );
	return sprintf( '%02d:%02d', $h, $i );
}

/* =========================================================================
   12) Cron — تذكير الموظفين الذين لم يرسلوا تحديثهم اليوم (فترة صباحية + فترة مسائية)
   يعمل كل 15 دقيقة، ويرسل بمجرد "وصول الوقت المحدد أو تجاوزه" (وليس تطابق دقيق للدقيقة)
   بشرط عدم إرسال تذكير هذه الفترة اليوم مسبقًا — هذا يضمن الإرسال حتى لو تأخر تشغيل
   الكرون بضع دقائق (وهذا طبيعي في ووردبريس لأنه يعتمد على زيارات الموقع).
   ========================================================================= */
add_action( 'et_daily_reminder_cron', function () {
	// نسجّل وقت آخر تنفيذ فعلي لهذا الخطاف (سواء عبر WP-Cron الداخلي أو الرابط الخارجي)
	// حتى تقدر صفحة الإعدادات تعرض للإدارة دليلاً حقيقيًا إن كان الفحص التلقائي شغّالاً
	// فعلاً أو متوقفًا (بدل انتظار وصول/عدم وصول بريد التذكير فعليًا لمعرفة ذلك).
	update_option( 'et_last_cron_tick', time() );

	$settings = ET_Settings::get();
	$now   = current_time( 'H:i' );
	$today = current_time( 'Y-m-d' );

	$morning_time = et_normalize_hhmm( $settings['reminder_time'] ?? '13:30' );
	if ( $morning_time !== '' && $now >= $morning_time ) {
		$last_sent = get_option( 'et_last_reminder_morning_date', '' );
		if ( $last_sent !== $today ) {
			do_action( 'et_reminder_time_reached', ET_Updates::not_submitted_today( 'morning' ), 'morning' );
			update_option( 'et_last_reminder_morning_date', $today );
		}
	}

	$evening_time = et_normalize_hhmm( $settings['evening_reminder_time'] ?? '' );
	if ( $evening_time !== '' && $now >= $evening_time ) {
		$last_sent = get_option( 'et_last_reminder_evening_date', '' );
		if ( $last_sent !== $today ) {
			do_action( 'et_reminder_time_reached', ET_Updates::not_submitted_today( 'evening' ), 'evening' );
			update_option( 'et_last_reminder_evening_date', $today );
		}
	}

	// تذكير "المهام غير المنجزة" — منفصل تمامًا عن تذكير "لم يصلنا تحديثك اليومي" أعلاه:
	// هذا يتابع مهام "المهام الأسبوعية" (Weekly Tasks) المرتبطة بيوم عمل محدد (الأحد–الخميس).
	// يعمل مرة واحدة فقط يوميًا عند وصول وقته المحدد، لكنه يُعيد تذكير الموظف كل يوم بأي مهمة
	// ما زالت غير منجزة — بغض النظر عن عدد الأيام التي مرّت على تاريخ استحقاقها — إلى أن يُنجزها.
	$task_reminder_time = et_normalize_hhmm( $settings['task_reminder_time'] ?? '08:00' );
	if ( ! empty( $settings['task_reminder_enabled'] ) && $task_reminder_time !== '' && $now >= $task_reminder_time ) {
		$last_sent = get_option( 'et_last_task_reminder_date', '' );
		if ( $last_sent !== $today ) {
			$yesterday = date( 'Y-m-d', strtotime( '-1 day', current_time( 'timestamp' ) ) );
			$grouped   = ET_WeeklyTasks::incomplete_by_employee_as_of( $yesterday );
			if ( ! empty( $grouped ) ) {
				et_send_task_reminders( $grouped, $settings['task_reminder_subject'] ?? '' );
			}
			update_option( 'et_last_task_reminder_date', $today );
		}
	}
} );

/**
 * يرسل تذكيرًا لكل موظف في القائمة عبر بريده، ويرجع تفاصيل النتيجة لكل واحد.
 * تُستخدم من كل من: الكرون التلقائي، وزر "تشغيل فحص التذكير الآن" التشخيصي.
 *
 * @return array مصفوفة عناصر { name, email, ok, error? } لكل موظف تمت معالجته.
 */
function et_send_employee_reminders( $not_submitted, $subject = '' ) {
	if ( empty( $subject ) ) $subject = 'تذكير: لم يصلنا تحديثك اليومي';
	$results = array();

	foreach ( $not_submitted as $emp ) {
		if ( empty( $emp->email ) || ! is_email( $emp->email ) ) {
			$results[] = array( 'name' => $emp->name, 'email' => '', 'ok' => false, 'error' => 'لا يوجد بريد إلكتروني مسجّل لهذا الموظف.' );
			error_log( '[ET_EmailNotify] تعذّر تذكير الموظف "' . $emp->name . '" — لا يوجد بريد إلكتروني مسجّل له.' );
			continue;
		}

		$message  = 'مرحبًا ' . $emp->name . "،\n\n";
		$message .= "لم يصلنا تحديثك اليومي حتى الآن. الرجاء تسجيل دخولك لنظام متابعة الموظفين وإرسال تحديث اليوم في أقرب وقت.\n\n";
		if ( ! empty( $emp->last_update_date ) ) {
			$message .= 'آخر تحديث مسجّل لك كان بتاريخ: ' . $emp->last_update_date . "\n\n";
		}
		$message .= "شكرًا لتعاونك.";

		$diag = ET_EmailNotify::send( $emp->email, $subject, $message, true );
		$results[] = array(
			'name'  => $emp->name,
			'email' => $emp->email,
			'ok'    => ! empty( $diag['ok'] ),
			'error' => $diag['error'] ?? null,
		);
	}

	return $results;
}

/**
 * يرسل لكل موظف تذكيرًا واحدًا يجمع كل مهامه غير المنجزة من يوم عمل محدد (عادة "أمس")، بدل
 * رسالة منفصلة لكل مهمة. تُستخدم من كل من: الكرون التلقائي (كل صباح)، وزر "تشغيل الآن" التشخيصي.
 *
 * @param array  $grouped مخرجات ET_WeeklyTasks::incomplete_by_employee_as_of() (أو incomplete_by_employee_for_date()) مباشرة.
 * @return array مصفوفة عناصر { name, email, ok, error?, tasks_count } لكل موظف تمت معالجته.
 */
function et_send_task_reminders( $grouped, $subject = '' ) {
	if ( empty( $subject ) ) $subject = 'تذكير: لديك مهام لم تُنجز بعد';
	$results = array();

	foreach ( $grouped as $row ) {
		$emp   = $row['employee'];
		$tasks = $row['tasks'];

		if ( empty( $emp['email'] ) || ! is_email( $emp['email'] ) ) {
			$results[] = array( 'name' => $emp['name'], 'email' => '', 'ok' => false, 'tasks_count' => count( $tasks ), 'error' => 'لا يوجد بريد إلكتروني مسجّل لهذا الموظف.' );
			error_log( '[ET_EmailNotify] تعذّر تذكير الموظف "' . $emp['name'] . '" بمهامه المتأخرة — لا يوجد بريد إلكتروني مسجّل له.' );
			continue;
		}

		$message  = 'مرحبًا ' . $emp['name'] . "،\n\n";
		$message .= count( $tasks ) === 1
			? "لديك مهمة سابقة لم تُنجز بعد:\n\n"
			: 'لديك ' . count( $tasks ) . " مهام سابقة لم تُنجز بعد:\n\n";
		foreach ( $tasks as $t ) {
			$message .= '• ' . $t['title'] . "\n";
		}
		$message .= "\nالرجاء تسجيل دخولك ومتابعتها في أقرب وقت.\n\nشكرًا لتعاونك.";

		$diag = ET_EmailNotify::send( $emp['email'], $subject, $message, true );
		$results[] = array(
			'name'        => $emp['name'],
			'email'       => $emp['email'],
			'ok'          => ! empty( $diag['ok'] ),
			'tasks_count' => count( $tasks ),
			'error'       => $diag['error'] ?? null,
		);
	}

	return $results;
}

/**
 * يرسل بريدًا للموظف بإشعاره أن الإدارة رفعت له مهامًا أسبوعية جديدة، مع تفصيل كل مهمة
 * (اليوم المستهدف من الأحد إلى الخميس + مدى الأهمية). تُستدعى من صفحة "المهام الأسبوعية"
 * في الإدارة مباشرة عند إضافة المهام، إذا كان خيار "إرسال بريد إلكتروني للموظف" مفعّلاً.
 *
 * @param object $employee صف الموظف (يجب أن يحتوي name/email).
 * @param array  $tasks    مصفوفة عناصر { title, task_day, priority } للمهام المُضافة للتو.
 * @return array مصفوفة تشخيصية { ok, to?, error? } مطابقة لمخرجات ET_EmailNotify::send().
 */
function et_send_weekly_tasks_notification( $employee, $tasks ) {
	if ( empty( $employee->email ) || ! is_email( $employee->email ) ) {
		return array( 'ok' => false, 'error' => 'لا يوجد بريد إلكتروني مسجّل لهذا الموظف — أضفه من ملفه الشخصي أولاً.' );
	}

	$settings    = ET_Settings::get();
	$system_name = ! empty( $settings['system_name'] ) ? $settings['system_name'] : 'متابعة';
	$subject     = 'لديك مهام جديدة — ' . $system_name;

	$message  = 'مرحبًا ' . $employee->name . "،\n\n";
	$message .= 'رفعت لك الإدارة ' . count( $tasks ) . ' مهمة جديدة عبر نظام "' . $system_name . '". الرجاء تسجيل الدخول ومراجعتها:' . "\n\n";

	foreach ( $tasks as $t ) {
		$day      = ET_WeeklyTasks::day_label( $t['task_day'] ?? '' );
		$priority = ET_WeeklyTasks::priority_label( $t['priority'] ?? 'medium' );
		$message .= '• [' . $day . ' — الأهمية: ' . $priority . '] ' . $t['title'] . "\n";
	}

	$message .= "\nشكرًا لتعاونك.";

	return ET_EmailNotify::send( $employee->email, $subject, $message, true );
}

/**
 * تذكير كل موظف لم يرسل تحديثه اليوم عبر بريده الإلكتروني الخاص.
 * تُستدعى مرة للفترة الصباحية ومرة للفترة المسائية (كل واحدة بقائمة موظفين مختلفة
 * حسب حقل "الفترة" في ملف كل موظف). موظف بفترة "كلا الفترتين" يُذكَّر في الفترتين
 * لو لم يرسل تحديثه بعد.
 */
add_action( 'et_reminder_time_reached', function ( $not_submitted, $shift = null ) {
	$settings = ET_Settings::get();
	if ( empty( $settings['employee_reminder_enabled'] ) ) return;
	if ( empty( $not_submitted ) ) return;

	et_send_employee_reminders( $not_submitted, $settings['employee_reminder_subject'] ?? '' );
}, 10, 2 );

/* =========================================================================
   13) التحقق من ترقية قاعدة البيانات + تشغيل الوحدات
   ========================================================================= */
add_action( 'plugins_loaded', function () {
	ET_Database::maybe_upgrade();
	ET_REST_API::instance();
	ET_Frontend::instance();

	if ( is_admin() ) {
		ET_Admin::instance();
	}
} );
