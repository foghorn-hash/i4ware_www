<?php
/**
 * Dedicated Web Hosting Order Form Shortcode: [i4ware_web_hosting_order_form]
 * Alias: [web_hosting_order]
 *
 * Pricing: 20 € / month (VAT 0%) per application or WordPress installation.
 * Supports Polylang (FI / EN / AR + RTL), dynamic per-app rows (Python, NodeJS, SpringBoot,
 * PHP 8 + MySQL / PostgreSQL checkboxes), company & responsible person details, Y-tunnus,
 * DNS / external domain registrar notice, live price calculator, and secure AJAX wp_mail().
 *
 * @package i4waresoftware
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Localized strings for Web Hosting Order Form (FI / EN / AR)
 */
function i4wh_get_order_form_strings($lang = 'fi')
{
	$strings = array(
		'fi' => array(
			'form_title'         => 'Web-hotellin tilauslomake',
			'form_subtitle'      => '20 € / kk (ALV 0 %) per sovellus tai WordPress-asennus · Laskutusväli 1 vuosi · Ubuntu Linux VPS (Leaseweb Amsterdam)',
			'dns_title'          => 'Tärkeää verkkotunnuksesta ja DNS-ohjauksesta',
			'dns_text'           => 'Verkkotunnus (domain) tulee hankkia erikseen haluamastasi nimipalvelusta / domain-rekisteröijältä, josta verkkotunnuksen DNS-asetukset (A-tietue) voidaan ohjata i4ware Softwaren palvelimen IP-osoitteeseen. Toimitamme IP-osoitteen ja DNS-ohjeet tilausvahvistuksen yhteydessä.',
			'dns_confirm'        => 'Ymmärrän, että verkkotunnus hankitaan erikseen ulkoisesta nimipalvelusta ja ohjataan DNS:ssä i4waren palvelimen IP-osoitteeseen.',

			'sec_company'        => '1. Yrityksen tiedot ja yhteystiedot',
			'company_name'       => 'Yrityksen nimi *',
			'business_id'        => 'Y-tunnus *',
			'business_id_ph'     => 'esim. 2739594-6',
			'company_email'      => 'Yrityksen sähköposti / laskutussähköposti *',
			'company_phone'      => 'Yrityksen puhelinnumero',
			'company_address'    => 'Laskutus- / katuosoite, postinumero ja toimipaikka',

			'sec_person'         => '2. Vastuuhenkilön tiedot',
			'person_name'        => 'Vastuuhenkilön nimi *',
			'person_role'        => 'Nimike / rooli',
			'person_email'       => 'Vastuuhenkilön sähköposti *',
			'person_phone'       => 'Vastuuhenkilön puhelinnumero *',

			'sec_wp'             => '3. Hostattavat WordPress-asennukset',
			'wp_count_label'     => 'WordPress-asennusten määrä (20 € / kk ALV 0 % / kpl)',
			'wp_domains_label'   => 'WordPress-sivustojen verkkotunnukset (yksi per rivi, valinnainen)',
			'wp_domains_ph'      => "esim.\nwww.yritys.fi\nblogi.yritys.fi",
			'general_db_label'   => 'Tarvittavat tietokannat (yleinen / WordPress)',

			'sec_apps'           => '4. Muut hostattavat sovellukset (Python, NodeJS, SpringBoot ym.)',
			'apps_hint'          => 'Lisää alle erikseen jokainen muu hostattava sovellus (20 € / kk ALV 0 % / sovellus). Voit valita sovelluskohtaisesti teknologian ja tietokannat sekä kuvata sovelluksen vapaassa tekstikentässä.',
			'add_app_btn'        => '+ Lisää muu sovellus (20 € / kk ALV 0 %)',
			'app_heading'        => 'Sovellus',
			'app_remove'         => 'Poista',
			'app_tech_label'     => 'Sovelluksen teknologia',
			'app_db_label'       => 'Sovelluksen tietokannat',
			'app_desc_label'     => 'Sovelluksen kuvaus, verkkotunnus ja lisätiedot (vapaa tekstikenttä) *',
			'app_desc_ph'        => 'Kuvaa sovellus (esim. verkkotunnus, Python/NodeJS/SpringBoot-versio, portti, taustaprosessit, Git-repo tai erikoistarpeet)...',

			'sec_summary'        => '5. Hinta-arvio & lisätiedot',
			'extra_notes'        => 'Muut lisätiedot tai toiveet asennukseen',
			'extra_notes_ph'     => 'Esim. sähköpostilaatikoiden määrä, toivottu aloituspäivä tai olemassa olevan sivuston siirto...',
			'sum_wp_line'        => 'WordPress-asennukset',
			'sum_apps_line'      => 'Muut sovellukset',
			'sum_total_mo'       => 'Yhteensä / kk (ALV 0 %)',
			'sum_total_yr'       => 'Vuosilaskutus (12 kk, ALV 0 %)',
			'sum_vat_note'       => 'Hintoihin lisätään voimassa oleva ALV 25,5 %',
			'unit_price_short'   => '× 20 € / kk',

			'accept_terms'       => 'Olen lukenut ja hyväksynyt Toimitusehdot:',
			'read_terms'         => 'Lue Toimitusehdot',
			'accept_privacy'     => 'Olen lukenut ja hyväksynyt Yksityisyydensuojaselosteen:',
			'read_privacy'       => 'Lue Yksityisyydensuojaseloste',
			'submit_btn'         => 'Lähetä web-hotellin tilaus →',
			'sending'            => 'Lähetetään tilausta...',
			'err_min_one'        => 'Valitse vähintään yksi WordPress-asennus tai lisää vähintään yksi muu sovellus.',
			'err_required'       => 'Täytä kaikki pakolliset kentät ja hyväksy DNS-ohje sekä ehdot.',
			'err_app_desc'       => 'Kirjoita lyhyt kuvaus jokaiselle lisätylle sovellukselle.',
			'err_generic'        => 'Lähetys epäonnistui. Yritä uudelleen tai ota yhteyttä sähköpostitse.',
			'success_msg'        => 'Kiitos tilauksesta! Web-hotellin tilauspyyntösi on vastaanotettu. Lähetämme sinulle vahvistuksen, palvelimen IP-osoitteen ja DNS-ohjeet pian.',
		),
		'en' => array(
			'form_title'         => 'Web Hosting Order Form',
			'form_subtitle'      => '€20 / month (VAT 0%) per application or WordPress installation · Annual billing · Ubuntu Linux VPS (Leaseweb Amsterdam)',
			'dns_title'          => 'Important Notice Regarding Domain & DNS Pointing',
			'dns_text'           => 'Your domain name must be registered separately with an external domain registrar / DNS provider where you can point the domain’s DNS records (A record) to i4ware Software’s Ubuntu server IP address. We will provide the server IP and DNS setup instructions upon order confirmation.',
			'dns_confirm'        => 'I understand that the domain must be purchased from an external DNS/domain provider and pointed via DNS to i4ware’s server IP address.',

			'sec_company'        => '1. Company Information & Contact Details',
			'company_name'       => 'Company Name *',
			'business_id'        => 'Business ID / VAT Number *',
			'business_id_ph'     => 'e.g. FI27395946 / 2739594-6',
			'company_email'      => 'Company / Billing Email *',
			'company_phone'      => 'Company Phone Number',
			'company_address'    => 'Billing / Street Address, Postal Code & City',

			'sec_person'         => '2. Responsible Contact Person',
			'person_name'        => 'Contact Person Full Name *',
			'person_role'        => 'Title / Role',
			'person_email'       => 'Contact Person Email *',
			'person_phone'       => 'Contact Person Phone *',

			'sec_wp'             => '3. WordPress Installations to Host',
			'wp_count_label'     => 'Number of WordPress Installations (€20 / mo VAT 0% each)',
			'wp_domains_label'   => 'WordPress Domain Names (one per line, optional)',
			'wp_domains_ph'      => "e.g.\nwww.company.com\nblog.company.com",
			'general_db_label'   => 'Databases Needed (General / WordPress)',

			'sec_apps'           => '4. Other Applications to Host (Python, NodeJS, SpringBoot, etc.)',
			'apps_hint'          => 'Add each non-WordPress application separately below (€20 / mo VAT 0% per app). Select the runtime stack and databases for each app and describe your requirements in the free-text field.',
			'add_app_btn'        => '+ Add Another Application (€20 / mo VAT 0%)',
			'app_heading'        => 'Application',
			'app_remove'         => 'Remove',
			'app_tech_label'     => 'Application Stack',
			'app_db_label'       => 'Application Databases',
			'app_desc_label'     => 'Application description, domain & notes (free text) *',
			'app_desc_ph'        => 'Describe the app (e.g., domain, Python/NodeJS/SpringBoot version, ports, background workers, Git repo, or special requirements)...',

			'sec_summary'        => '5. Price Summary & Additional Notes',
			'extra_notes'        => 'Additional Notes or Setup Requests',
			'extra_notes_ph'     => 'e.g., number of email mailboxes, preferred launch date, or existing site migration...',
			'sum_wp_line'        => 'WordPress installations',
			'sum_apps_line'      => 'Other applications',
			'sum_total_mo'       => 'Total / month (VAT 0%)',
			'sum_total_yr'       => 'Annual billing (12 months, VAT 0%)',
			'sum_vat_note'       => 'Applicable VAT (25.5% in Finland) is added to net prices',
			'unit_price_short'   => '× €20 / mo',

			'accept_terms'       => 'I have read and accepted the Delivery Terms:',
			'read_terms'         => 'Read Terms',
			'accept_privacy'     => 'I have read and accepted the Privacy Policy:',
			'read_privacy'       => 'Read Privacy Policy',
			'submit_btn'         => 'Submit Hosting Order →',
			'sending'            => 'Submitting order...',
			'err_min_one'        => 'Please select at least 1 WordPress installation or add at least 1 other application.',
			'err_required'       => 'Please complete all required fields and accept the DNS notice and terms.',
			'err_app_desc'       => 'Please enter a brief description for each added application.',
			'err_generic'        => 'Submission failed. Please try again or contact us by email.',
			'success_msg'        => 'Thank you for your order! We have received your web hosting request and will send confirmation along with the server IP and DNS instructions shortly.',
		),
		'ar' => array(
			'form_title'         => 'نموذج طلب استضافة المواقع والتطبيقات',
			'form_subtitle'      => '20 € / شهرياً (بدون ضريبة 0%) لكل تطبيق أو تثبيت ووردبريس · فوترة سنوية · خادم Ubuntu Linux VPS',
			'dns_title'          => 'ملاحظة مهمة حول اسم النطاق وتوجيه DNS',
			'dns_text'           => 'يجب تسجيل اسم النطاق (Domain) بشكل منفصل لدى مزود نطاقات/DNS خارجي يتيح توجيه سجل DNS (سجل A) إلى عنوان IP الخاص بخادم Ubuntu لدى i4ware Software. سنزودك بعنوان IP وإرشادات DNS عند تأكيد الطلب.',
			'dns_confirm'        => 'أفهم أنه يجب الحصول على اسم النطاق من مزود DNS خارجي وتوجيهه عبر DNS إلى عنوان IP الخاص بخادم i4ware.',

			'sec_company'        => '1. بيانات الشركة ومعلومات الاتصال',
			'company_name'       => 'اسم الشركة *',
			'business_id'        => 'الرقم التجاري / الضريبي (Y-tunnus) *',
			'business_id_ph'     => 'مثال: 2739594-6',
			'company_email'      => 'البريد الإلكتروني للشركة / الفوترة *',
			'company_phone'      => 'رقم هاتف الشركة',
			'company_address'    => 'العنوان الكامل للفوترة',

			'sec_person'         => '2. بيانات الشخص المسؤول',
			'person_name'        => 'اسم الشخص المسؤول *',
			'person_role'        => 'المسمى الوظيفي',
			'person_email'       => 'البريد الإلكتروني للشخص المسؤول *',
			'person_phone'       => 'رقم هاتف الشخص المسؤول *',

			'sec_wp'             => '3. تثبيتات WordPress المطلوب استضافتها',
			'wp_count_label'     => 'عدد تثبيتات ووردبريس (20 € / شهرياً بدون ضريبة لكل تثبيت)',
			'wp_domains_label'   => 'أسماء نطاقات ووردبريس (نطاق في كل سطر، اختياري)',
			'wp_domains_ph'      => "www.company.com\nblog.company.com",
			'general_db_label'   => 'قواعد البيانات المطلوبة (عام / ووردبريس)',

			'sec_apps'           => '4. تطبيقات أخرى للاستضافة (Python وNodeJS وSpringBoot وغيرها)',
			'apps_hint'          => 'أضف كل تطبيق غير ووردبريس أدناه بشكل منفصل (20 € / شهرياً بدون ضريبة لكل تطبيق)، وحدد التقنية وقواعد البيانات والوصف.',
			'add_app_btn'        => '+ إضافة تطبيق آخر (20 € / شهرياً بدون ضريبة)',
			'app_heading'        => 'تطبيق',
			'app_remove'         => 'حذف',
			'app_tech_label'     => 'تقنية التطبيق',
			'app_db_label'       => 'قواعد بيانات التطبيق',
			'app_desc_label'     => 'وصف التطبيق والنطاق والتفاصيل (حقل نصي حر) *',
			'app_desc_ph'        => 'اشرح تفاصيل التطبيق (النطاق، إصدار Python/NodeJS/SpringBoot، المنافذ، مستودع Git أو متطلبات خاصة)...',

			'sec_summary'        => '5. ملخص السعر والملاحظات الإضافية',
			'extra_notes'        => 'ملاحظات إضافية أو طلبات التثبيت',
			'extra_notes_ph'     => 'مثال: عدد حسابات البريد الإلكتروني أو موعد البدء المطلوب...',
			'sum_wp_line'        => 'تثبيتات ووردبريس',
			'sum_apps_line'      => 'التطبيقات الأخرى',
			'sum_total_mo'       => 'الإجمالي الشهري (بدون ضريبة 0%)',
			'sum_total_yr'       => 'الفوترة السنوية (12 شهراً، بدون ضريبة 0%)',
			'sum_vat_note'       => 'تُضاف ضريبة القيمة المضافة المعمول بها (25.5% في فنلندا) عند الاقتضاء',
			'unit_price_short'   => '× 20 € / شهرياً',

			'accept_terms'       => 'لقد قرأت ووافقت على شروط التوريد:',
			'read_terms'         => 'قراءة الشروط',
			'accept_privacy'     => 'لقد قرأت ووافقت على سياسة الخصوصية:',
			'read_privacy'       => 'قراءة سياسة الخصوصية',
			'submit_btn'         => 'إرسال طلب الاستضافة ←',
			'sending'            => 'جاري إرسال الطلب...',
			'err_min_one'        => 'يرجى تحديد تثبيت ووردبريس واحد على الأقل أو إضافة تطبيق آخر واحد على الأقل.',
			'err_required'       => 'يرجى تعبئة جميع الحقول المطلوبة والموافقة على إشعار DNS والشروط.',
			'err_app_desc'       => 'يرجى كتابة وصف مختصر لكل تطبيق مضاف.',
			'err_generic'        => 'فشل الإرسال. يرجى المحاولة مرة أخرى أو التواصل معنا عبر البريد الإلكتروني.',
			'success_msg'        => 'شكراً لطلبك! تم استلام طلب استضافة المواقع وسنرسل لك التأكيد وعنوان IP الخاص بالخادم وإرشادات DNS قريباً.',
		),
	);

	return isset($strings[$lang]) ? $strings[$lang] : $strings['fi'];
}

/**
 * Shortcode Renderer: [i4ware_web_hosting_order_form] / [web_hosting_order]
 */
function i4ware_web_hosting_order_form_shortcode($atts = array())
{
	$atts = shortcode_atts(array(
		'lang' => '',
	), $atts, 'i4ware_web_hosting_order_form');

	$lang = !empty($atts['lang'])
		? sanitize_key($atts['lang'])
		: (function_exists('pll_current_language') ? strtolower((string) pll_current_language()) : 'fi');

	if (!in_array($lang, array('fi', 'en', 'ar'), true)) {
		$lang = 'fi';
	}

	$s            = i4wh_get_order_form_strings($lang);
	$terms_link   = get_theme_mod("wp_quote_terms_link_{$lang}", home_url('/toimitusehdot/'));
	$privacy_link = get_theme_mod("wp_quote_privacy_link_{$lang}", home_url('/tietosuojaseloste/'));
	$uid          = 'i4wh-' . wp_rand(1000, 9999);
	$ajax_url     = admin_url('admin-ajax.php');

	ob_start();
	?>
	<style>
		.i4wh-order-wrap {
			width: 100%;
			max-width: 100%;
			margin: 0;
			background: #0e1320;
			border: 1px solid rgba(255, 255, 255, 0.12);
			border-radius: 20px;
			padding: 36px;
			color: #f1f5f9;
			font-family: 'Plus Jakarta Sans', 'Montserrat', system-ui, -apple-system, sans-serif;
			box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
			text-align: left;
		}
		.i4wh-order-wrap .i4wh-form {
			width: 100%;
			max-width: 100%;
		}
		.i4wh-order-wrap[dir="rtl"] {
			direction: rtl;
			text-align: right;
		}
		.i4wh-order-wrap *,
		.i4wh-order-wrap *::before,
		.i4wh-order-wrap *::after {
			box-sizing: border-box;
		}
		.i4wh-order-head {
			margin-bottom: 26px;
			padding-bottom: 20px;
			border-bottom: 1px solid rgba(255, 255, 255, 0.1);
		}
		.i4wh-order-head h3 {
			margin: 0 0 8px !important;
			font-size: clamp(22px, 3vw, 30px);
			color: #ffffff !important;
			font-weight: 700;
		}
		.i4wh-order-head p {
			margin: 0;
			font-size: 14.5px;
			color: #94a3b8;
		}
		.i4wh-dns-notice {
			background: rgba(20, 168, 232, 0.1);
			border: 1px solid rgba(20, 168, 232, 0.42);
			border-radius: 14px;
			padding: 18px 20px;
			margin-bottom: 28px;
		}
		.i4wh-dns-notice strong {
			display: block;
			color: #7dd3fc;
			font-size: 15px;
			margin-bottom: 6px;
		}
		.i4wh-dns-notice p {
			margin: 0;
			font-size: 14px;
			color: #e2e8f0;
			line-height: 1.6;
		}
		.i4wh-section {
			margin-bottom: 28px;
			padding-bottom: 24px;
			border-bottom: 1px solid rgba(255, 255, 255, 0.08);
		}
		.i4wh-section-title {
			font-size: 17px;
			font-weight: 700;
			color: #ffffff !important;
			margin: 0 0 16px !important;
		}
		.i4wh-grid-2 {
			display: grid;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			gap: 16px;
		}
		.i4wh-field {
			display: flex;
			flex-direction: column;
			gap: 6px;
			margin-bottom: 14px;
		}
		.i4wh-field--full {
			grid-column: 1 / -1;
		}
		.i4wh-field label {
			font-size: 13.5px;
			font-weight: 600;
			color: #cbd5e1;
		}
		.i4wh-order-wrap input[type="text"],
		.i4wh-order-wrap input[type="email"],
		.i4wh-order-wrap input[type="tel"],
		.i4wh-order-wrap input[type="number"],
		.i4wh-order-wrap textarea {
			width: 100%;
			background: #070b14;
			border: 1px solid rgba(255, 255, 255, 0.16);
			border-radius: 10px;
			padding: 12px 14px;
			color: #ffffff;
			font-size: 14.5px;
			font-family: inherit;
			transition: border-color 0.2s ease, box-shadow 0.2s ease;
		}
		.i4wh-order-wrap input:focus,
		.i4wh-order-wrap textarea:focus {
			outline: none;
			border-color: #14a8e8;
			box-shadow: 0 0 0 3px rgba(20, 168, 232, 0.22);
		}
		.i4wh-check-row {
			display: flex;
			flex-wrap: wrap;
			gap: 12px;
			margin-top: 4px;
		}
		.i4wh-check-pill {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			background: rgba(255, 255, 255, 0.04);
			border: 1px solid rgba(255, 255, 255, 0.15);
			border-radius: 999px;
			padding: 8px 14px;
			font-size: 13.5px;
			font-weight: 600;
			color: #e2e8f0;
			cursor: pointer;
			transition: border-color 0.2s ease, background 0.2s ease;
		}
		.i4wh-check-pill:hover {
			border-color: #14a8e8;
			background: rgba(20, 168, 232, 0.12);
		}
		.i4wh-check-pill input[type="checkbox"] {
			width: 16px;
			height: 16px;
			accent-color: #14a8e8;
			margin: 0;
		}
		.i4wh-apps-list {
			display: flex;
			flex-direction: column;
			gap: 16px;
			margin: 16px 0;
		}
		.i4wh-app-card {
			background: rgba(255, 255, 255, 0.03);
			border: 1px solid rgba(255, 255, 255, 0.12);
			border-radius: 14px;
			padding: 18px 20px;
		}
		.i4wh-app-card-head {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			margin-bottom: 14px;
		}
		.i4wh-app-card-title {
			font-size: 15px;
			font-weight: 700;
			color: #7dd3fc;
		}
		.i4wh-btn-remove {
			background: rgba(239, 68, 68, 0.14);
			border: 1px solid rgba(239, 68, 68, 0.45);
			color: #fca5a5;
			border-radius: 8px;
			padding: 6px 12px;
			font-size: 12.5px;
			font-weight: 600;
			cursor: pointer;
			transition: background 0.2s ease;
		}
		.i4wh-btn-remove:hover {
			background: rgba(239, 68, 68, 0.28);
			color: #ffffff;
		}
		.i4wh-btn-add {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			background: rgba(20, 168, 232, 0.14);
			border: 1px dashed rgba(20, 168, 232, 0.65);
			color: #7dd3fc;
			border-radius: 10px;
			padding: 11px 18px;
			font-size: 14px;
			font-weight: 700;
			cursor: pointer;
			transition: background 0.2s ease, color 0.2s ease;
		}
		.i4wh-btn-add:hover {
			background: rgba(20, 168, 232, 0.28);
			color: #ffffff;
		}
		.i4wh-summary-box {
			background: linear-gradient(135deg, rgba(20, 168, 232, 0.12) 0%, rgba(99, 102, 241, 0.12) 100%);
			border: 1px solid rgba(20, 168, 232, 0.35);
			border-radius: 14px;
			padding: 20px 22px;
			margin-bottom: 22px;
		}
		.i4wh-summary-row {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 12px;
			padding: 6px 0;
			font-size: 14.5px;
			color: #e2e8f0;
		}
		.i4wh-summary-row--total {
			margin-top: 8px;
			padding-top: 12px;
			border-top: 1px solid rgba(255, 255, 255, 0.15);
			font-size: 18px;
			font-weight: 800;
			color: #ffffff;
		}
		.i4wh-summary-vat {
			margin-top: 8px;
			font-size: 12.5px;
			color: #94a3b8;
		}
		.i4wh-consent-list {
			display: flex;
			flex-direction: column;
			gap: 12px;
			margin: 20px 0 24px;
		}
		.i4wh-consent-item {
			display: flex;
			align-items: flex-start;
			gap: 10px;
			font-size: 13.5px;
			color: #cbd5e1;
			cursor: pointer;
			line-height: 1.5;
		}
		.i4wh-consent-item input[type="checkbox"] {
			margin-top: 3px;
			width: 17px;
			height: 17px;
			flex-shrink: 0;
			accent-color: #14a8e8;
		}
		.i4wh-consent-item a {
			color: #7dd3fc !important;
			text-decoration: underline !important;
		}
		.i4wh-submit-btn {
			width: 100%;
			background: linear-gradient(135deg, #14a8e8 0%, #6366f1 100%);
			color: #ffffff;
			border: none;
			border-radius: 12px;
			padding: 15px 24px;
			font-size: 16px;
			font-weight: 700;
			cursor: pointer;
			transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
			box-shadow: 0 10px 26px rgba(20, 168, 232, 0.3);
		}
		.i4wh-submit-btn:hover {
			transform: translateY(-1px);
			box-shadow: 0 14px 32px rgba(99, 102, 241, 0.4);
		}
		.i4wh-submit-btn:disabled {
			opacity: 0.65;
			cursor: not-allowed;
		}
		.i4wh-feedback {
			margin-top: 16px;
			padding: 14px 16px;
			border-radius: 10px;
			font-size: 14px;
			font-weight: 600;
			display: none;
		}
		.i4wh-feedback.is-success {
			display: block;
			background: rgba(34, 197, 94, 0.14);
			border: 1px solid rgba(34, 197, 94, 0.45);
			color: #86efac;
		}
		.i4wh-feedback.is-error {
			display: block;
			background: rgba(239, 68, 68, 0.14);
			border: 1px solid rgba(239, 68, 68, 0.45);
			color: #fca5a5;
		}
		@media (max-width: 720px) {
			.i4wh-order-wrap {
				padding: 22px 18px;
			}
			.i4wh-grid-2 {
				grid-template-columns: 1fr;
			}
		}
	</style>

	<div class="i4wh-order-wrap" id="<?php echo esc_attr($uid); ?>"<?php echo ('ar' === $lang) ? ' dir="rtl"' : ''; ?>>
		<div class="i4wh-order-head">
			<h3><?php echo esc_html($s['form_title']); ?></h3>
			<p><?php echo esc_html($s['form_subtitle']); ?></p>
		</div>

		<div class="i4wh-dns-notice">
			<strong>🌐 <?php echo esc_html($s['dns_title']); ?></strong>
			<p><?php echo esc_html($s['dns_text']); ?></p>
		</div>

		<form class="i4wh-form" novalidate>
			<?php wp_nonce_field('i4ware_hosting_order_nonce', 'i4wh_nonce'); ?>
			<input type="hidden" name="action" value="i4ware_hosting_order_send" />
			<input type="hidden" name="lang" value="<?php echo esc_attr($lang); ?>" />
			<!-- Honeypot -->
			<div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
				<input type="text" name="i4wh_hp_website" tabindex="-1" autocomplete="off" value="" />
			</div>

			<!-- 1. COMPANY DETAILS -->
			<div class="i4wh-section">
				<h4 class="i4wh-section-title"><?php echo esc_html($s['sec_company']); ?></h4>
				<div class="i4wh-grid-2">
					<div class="i4wh-field">
						<label><?php echo esc_html($s['company_name']); ?></label>
						<input type="text" name="company_name" required />
					</div>
					<div class="i4wh-field">
						<label><?php echo esc_html($s['business_id']); ?></label>
						<input type="text" name="business_id" placeholder="<?php echo esc_attr($s['business_id_ph']); ?>" required />
					</div>
					<div class="i4wh-field">
						<label><?php echo esc_html($s['company_email']); ?></label>
						<input type="email" name="company_email" required />
					</div>
					<div class="i4wh-field">
						<label><?php echo esc_html($s['company_phone']); ?></label>
						<input type="tel" name="company_phone" />
					</div>
					<div class="i4wh-field i4wh-field--full">
						<label><?php echo esc_html($s['company_address']); ?></label>
						<input type="text" name="company_address" />
					</div>
				</div>
			</div>

			<!-- 2. RESPONSIBLE PERSON -->
			<div class="i4wh-section">
				<h4 class="i4wh-section-title"><?php echo esc_html($s['sec_person']); ?></h4>
				<div class="i4wh-grid-2">
					<div class="i4wh-field">
						<label><?php echo esc_html($s['person_name']); ?></label>
						<input type="text" name="person_name" required />
					</div>
					<div class="i4wh-field">
						<label><?php echo esc_html($s['person_role']); ?></label>
						<input type="text" name="person_role" />
					</div>
					<div class="i4wh-field">
						<label><?php echo esc_html($s['person_email']); ?></label>
						<input type="email" name="person_email" required />
					</div>
					<div class="i4wh-field">
						<label><?php echo esc_html($s['person_phone']); ?></label>
						<input type="tel" name="person_phone" required />
					</div>
				</div>
			</div>

			<!-- 3. WORDPRESS INSTALLATIONS -->
			<div class="i4wh-section">
				<h4 class="i4wh-section-title"><?php echo esc_html($s['sec_wp']); ?></h4>
				<div class="i4wh-grid-2">
					<div class="i4wh-field">
						<label><?php echo esc_html($s['wp_count_label']); ?></label>
						<input type="number" name="wp_count" class="i4wh-wp-count" min="0" max="100" step="1" value="1" />
					</div>
					<div class="i4wh-field">
						<label><?php echo esc_html($s['general_db_label']); ?></label>
						<div class="i4wh-check-row">
							<label class="i4wh-check-pill">
								<input type="checkbox" name="general_databases[]" value="MySQL" checked />
								<span>MySQL</span>
							</label>
							<label class="i4wh-check-pill">
								<input type="checkbox" name="general_databases[]" value="PostgreSQL" />
								<span>PostgreSQL</span>
							</label>
						</div>
					</div>
					<div class="i4wh-field i4wh-field--full">
						<label><?php echo esc_html($s['wp_domains_label']); ?></label>
						<textarea name="wp_domains" rows="2" placeholder="<?php echo esc_attr($s['wp_domains_ph']); ?>"></textarea>
					</div>
				</div>
			</div>

			<!-- 4. OTHER APPLICATIONS (PYTHON, NODEJS, SPRINGBOOT + FREE TEXT PER APP) -->
			<div class="i4wh-section">
				<h4 class="i4wh-section-title"><?php echo esc_html($s['sec_apps']); ?></h4>
				<p style="margin:0 0 12px; font-size:13.5px; color:#94a3b8;"><?php echo esc_html($s['apps_hint']); ?></p>

				<div class="i4wh-apps-list" data-apps-list></div>

				<button type="button" class="i4wh-btn-add" data-add-app>
					<?php echo esc_html($s['add_app_btn']); ?>
				</button>
			</div>

			<!-- 5. PRICE SUMMARY & NOTES -->
			<div class="i4wh-section" style="border-bottom:none; padding-bottom:0; margin-bottom:0;">
				<h4 class="i4wh-section-title"><?php echo esc_html($s['sec_summary']); ?></h4>

				<div class="i4wh-summary-box">
					<div class="i4wh-summary-row">
						<span><?php echo esc_html($s['sum_wp_line']); ?> (<span data-sum-wp-count>1</span> <?php echo esc_html($s['unit_price_short']); ?>)</span>
						<strong data-sum-wp-price>20 €</strong>
					</div>
					<div class="i4wh-summary-row">
						<span><?php echo esc_html($s['sum_apps_line']); ?> (<span data-sum-apps-count>0</span> <?php echo esc_html($s['unit_price_short']); ?>)</span>
						<strong data-sum-apps-price>0 €</strong>
					</div>
					<div class="i4wh-summary-row i4wh-summary-row--total">
						<span><?php echo esc_html($s['sum_total_mo']); ?></span>
						<span data-sum-total-mo>20 € / kk</span>
					</div>
					<div class="i4wh-summary-row">
						<span><?php echo esc_html($s['sum_total_yr']); ?></span>
						<strong data-sum-total-yr>240 € / vuosi</strong>
					</div>
					<div class="i4wh-summary-vat" data-sum-vat-gross><?php echo esc_html($s['sum_vat_note']); ?></div>
				</div>

				<div class="i4wh-field">
					<label><?php echo esc_html($s['extra_notes']); ?></label>
					<textarea name="extra_notes" rows="3" placeholder="<?php echo esc_attr($s['extra_notes_ph']); ?>"></textarea>
				</div>

				<div class="i4wh-consent-list">
					<label class="i4wh-consent-item">
						<input type="checkbox" name="dns_confirmed" value="1" required />
						<span><?php echo esc_html($s['dns_confirm']); ?></span>
					</label>
					<label class="i4wh-consent-item">
						<input type="checkbox" name="accept_terms" value="1" required />
						<span><?php echo esc_html($s['accept_terms']); ?> <a href="<?php echo esc_url($terms_link); ?>" target="_blank" rel="noopener"><?php echo esc_html($s['read_terms']); ?></a></span>
					</label>
					<label class="i4wh-consent-item">
						<input type="checkbox" name="accept_privacy" value="1" required />
						<span><?php echo esc_html($s['accept_privacy']); ?> <a href="<?php echo esc_url($privacy_link); ?>" target="_blank" rel="noopener"><?php echo esc_html($s['read_privacy']); ?></a></span>
					</label>
				</div>

				<button type="submit" class="i4wh-submit-btn" data-submit-btn>
					<?php echo esc_html($s['submit_btn']); ?>
				</button>

				<div class="i4wh-feedback" data-feedback role="alert"></div>
			</div>
		</form>
	</div>

	<script>
	(function () {
		var root = document.getElementById('<?php echo esc_js($uid); ?>');
		if (!root) return;

		var form = root.querySelector('.i4wh-form');
		var wpCountInput = root.querySelector('.i4wh-wp-count');
		var appsList = root.querySelector('[data-apps-list]');
		var addAppBtn = root.querySelector('[data-add-app]');
		var submitBtn = root.querySelector('[data-submit-btn]');
		var feedback = root.querySelector('[data-feedback]');

		var sumWpCount = root.querySelector('[data-sum-wp-count]');
		var sumWpPrice = root.querySelector('[data-sum-wp-price]');
		var sumAppsCount = root.querySelector('[data-sum-apps-count]');
		var sumAppsPrice = root.querySelector('[data-sum-apps-price]');
		var sumTotalMo = root.querySelector('[data-sum-total-mo]');
		var sumTotalYr = root.querySelector('[data-sum-total-yr]');
		var sumVatGross = root.querySelector('[data-sum-vat-gross]');

		var UNIT_PRICE = 20;
		var i18n = <?php echo wp_json_encode($s); ?>;
		var lang = '<?php echo esc_js($lang); ?>';
		var ajaxUrl = '<?php echo esc_js($ajax_url); ?>';
		var moUnit = (lang === 'en') ? '€ / mo' : ((lang === 'ar') ? '€ / شهرياً' : '€ / kk');
		var yrUnit = (lang === 'en') ? '€ / yr' : ((lang === 'ar') ? '€ / سنوياً' : '€ / vuosi');

		function reindexApps() {
			var cards = Array.prototype.slice.call(appsList.querySelectorAll('.i4wh-app-card'));
			cards.forEach(function (card, idx) {
				var titleEl = card.querySelector('.i4wh-app-card-title');
				if (titleEl) {
					titleEl.textContent = i18n.app_heading + ' #' + (idx + 1) + ' (20 ' + moUnit + ')';
				}
				card.querySelectorAll('[data-field]').forEach(function (el) {
					var field = el.getAttribute('data-field');
					if (field === 'tech') {
						el.name = 'other_apps[' + idx + '][tech][]';
					} else if (field === 'db') {
						el.name = 'other_apps[' + idx + '][db][]';
					} else if (field === 'desc') {
						el.name = 'other_apps[' + idx + '][desc]';
					}
				});
			});
			updateTotals();
		}

		function updateTotals() {
			var wpCount = Math.max(0, parseInt(wpCountInput.value, 10) || 0);
			var appsCount = appsList.querySelectorAll('.i4wh-app-card').length;
			var wpCost = wpCount * UNIT_PRICE;
			var appsCost = appsCount * UNIT_PRICE;
			var totalMo = wpCost + appsCost;
			var totalYr = totalMo * 12;
			var grossMo = (totalMo * 1.255).toFixed(2).replace('.', ',');
			var grossYr = (totalYr * 1.255).toFixed(2).replace('.', ',');

			if (sumWpCount) sumWpCount.textContent = String(wpCount);
			if (sumWpPrice) sumWpPrice.textContent = wpCost + ' €';
			if (sumAppsCount) sumAppsCount.textContent = String(appsCount);
			if (sumAppsPrice) sumAppsPrice.textContent = appsCost + ' €';
			if (sumTotalMo) sumTotalMo.textContent = totalMo + ' ' + moUnit;
			if (sumTotalYr) sumTotalYr.textContent = totalYr + ' ' + yrUnit;
			if (sumVatGross) {
				sumVatGross.textContent = i18n.sum_vat_note + ' (' + grossMo + ' ' + moUnit + ' / ' + grossYr + ' ' + yrUnit + ').';
			}
		}

		function createAppCard() {
			var card = document.createElement('div');
			card.className = 'i4wh-app-card';
			card.innerHTML =
				'<div class="i4wh-app-card-head">' +
					'<span class="i4wh-app-card-title"></span>' +
					'<button type="button" class="i4wh-btn-remove" data-remove-app>' + i18n.app_remove + ' &times;</button>' +
				'</div>' +
				'<div class="i4wh-grid-2">' +
					'<div class="i4wh-field">' +
						'<label>' + i18n.app_tech_label + '</label>' +
						'<div class="i4wh-check-row">' +
							'<label class="i4wh-check-pill"><input type="checkbox" data-field="tech" value="Python" /><span>Python</span></label>' +
							'<label class="i4wh-check-pill"><input type="checkbox" data-field="tech" value="NodeJS" /><span>NodeJS</span></label>' +
							'<label class="i4wh-check-pill"><input type="checkbox" data-field="tech" value="SpringBoot" /><span>SpringBoot</span></label>' +
							'<label class="i4wh-check-pill"><input type="checkbox" data-field="tech" value="PHP 8" /><span>PHP 8</span></label>' +
						'</div>' +
					'</div>' +
					'<div class="i4wh-field">' +
						'<label>' + i18n.app_db_label + '</label>' +
						'<div class="i4wh-check-row">' +
							'<label class="i4wh-check-pill"><input type="checkbox" data-field="db" value="MySQL" /><span>MySQL</span></label>' +
							'<label class="i4wh-check-pill"><input type="checkbox" data-field="db" value="PostgreSQL" /><span>PostgreSQL</span></label>' +
						'</div>' +
					'</div>' +
					'<div class="i4wh-field i4wh-field--full">' +
						'<label>' + i18n.app_desc_label + '</label>' +
						'<textarea rows="3" data-field="desc" required placeholder="' + i18n.app_desc_ph.replace(/"/g, '&quot;') + '"></textarea>' +
					'</div>' +
				'</div>';

			card.querySelector('[data-remove-app]').addEventListener('click', function () {
				card.remove();
				reindexApps();
			});

			appsList.appendChild(card);
			reindexApps();
		}

		if (addAppBtn) {
			addAppBtn.addEventListener('click', createAppCard);
		}
		if (wpCountInput) {
			wpCountInput.addEventListener('input', updateTotals);
			wpCountInput.addEventListener('change', updateTotals);
		}
		updateTotals();

		function showFeedback(type, msg) {
			feedback.className = 'i4wh-feedback ' + (type === 'success' ? 'is-success' : 'is-error');
			feedback.textContent = msg;
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			feedback.className = 'i4wh-feedback';
			feedback.textContent = '';

			var wpCount = Math.max(0, parseInt(wpCountInput.value, 10) || 0);
			var appCards = appsList.querySelectorAll('.i4wh-app-card');
			if (wpCount <= 0 && appCards.length === 0) {
				showFeedback('error', i18n.err_min_one);
				return;
			}

			for (var i = 0; i < appCards.length; i++) {
				var descEl = appCards[i].querySelector('textarea[data-field="desc"]');
				if (descEl && descEl.value.trim() === '') {
					showFeedback('error', i18n.err_app_desc);
					descEl.focus();
					return;
				}
			}

			if (!form.checkValidity()) {
				showFeedback('error', i18n.err_required);
				form.reportValidity();
				return;
			}

			submitBtn.disabled = true;
			var origLabel = submitBtn.textContent;
			submitBtn.textContent = i18n.sending;

			var fd = new FormData(form);
			fetch(ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: fd
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success) {
						showFeedback('success', (res.data && res.data.message) ? res.data.message : i18n.success_msg);
						form.reset();
						appsList.innerHTML = '';
						updateTotals();
					} else {
						showFeedback('error', (res && res.data && res.data.message) ? res.data.message : i18n.err_generic);
					}
				})
				.catch(function () {
					showFeedback('error', i18n.err_generic);
				})
				.finally(function () {
					submitBtn.disabled = false;
					submitBtn.textContent = origLabel;
				});
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}

add_shortcode('i4ware_web_hosting_order_form', 'i4ware_web_hosting_order_form_shortcode');
add_shortcode('web_hosting_order', 'i4ware_web_hosting_order_form_shortcode');

/**
 * AJAX Handler for [i4ware_web_hosting_order_form]
 */
add_action('wp_ajax_i4ware_hosting_order_send', 'i4ware_hosting_order_send_handler');
add_action('wp_ajax_nopriv_i4ware_hosting_order_send', 'i4ware_hosting_order_send_handler');

function i4ware_hosting_order_send_handler()
{
	$lang = isset($_POST['lang']) ? sanitize_key(wp_unslash($_POST['lang'])) : 'fi';
	if (!in_array($lang, array('fi', 'en', 'ar'), true)) {
		$lang = 'fi';
	}
	$s = i4wh_get_order_form_strings($lang);

	if (!isset($_POST['i4wh_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['i4wh_nonce'])), 'i4ware_hosting_order_nonce')) {
		wp_send_json_error(array('message' => $s['err_generic']), 403);
	}

	// Honeypot check
	if (!empty($_POST['i4wh_hp_website'])) {
		wp_send_json_success(array('message' => $s['success_msg']));
	}

	if (empty($_POST['dns_confirmed']) || empty($_POST['accept_terms']) || empty($_POST['accept_privacy'])) {
		wp_send_json_error(array('message' => $s['err_required']), 400);
	}

	$company_name    = sanitize_text_field(wp_unslash($_POST['company_name'] ?? ''));
	$business_id     = sanitize_text_field(wp_unslash($_POST['business_id'] ?? ''));
	$company_email   = sanitize_email(wp_unslash($_POST['company_email'] ?? ''));
	$company_phone   = sanitize_text_field(wp_unslash($_POST['company_phone'] ?? ''));
	$company_address = sanitize_text_field(wp_unslash($_POST['company_address'] ?? ''));

	$person_name  = sanitize_text_field(wp_unslash($_POST['person_name'] ?? ''));
	$person_role  = sanitize_text_field(wp_unslash($_POST['person_role'] ?? ''));
	$person_email = sanitize_email(wp_unslash($_POST['person_email'] ?? ''));
	$person_phone = sanitize_text_field(wp_unslash($_POST['person_phone'] ?? ''));

	if ('' === $company_name || '' === $business_id || '' === $company_email || '' === $person_name || '' === $person_email || '' === $person_phone) {
		wp_send_json_error(array('message' => $s['err_required']), 400);
	}

	$wp_count   = max(0, min(100, (int) ($_POST['wp_count'] ?? 0)));
	$wp_domains = sanitize_textarea_field(wp_unslash($_POST['wp_domains'] ?? ''));

	$general_dbs = array();
	if (isset($_POST['general_databases']) && is_array($_POST['general_databases'])) {
		foreach (wp_unslash($_POST['general_databases']) as $db) {
			$db = sanitize_text_field($db);
			if (in_array($db, array('MySQL', 'PostgreSQL'), true)) {
				$general_dbs[] = $db;
			}
		}
	}

	$other_apps = array();
	if (isset($_POST['other_apps']) && is_array($_POST['other_apps'])) {
		$allowed_tech = array('Python', 'NodeJS', 'SpringBoot', 'PHP 8');
		$allowed_db   = array('MySQL', 'PostgreSQL');
		foreach (wp_unslash($_POST['other_apps']) as $row) {
			if (!is_array($row)) {
				continue;
			}
			$desc = sanitize_textarea_field($row['desc'] ?? '');
			if ('' === trim($desc)) {
				continue;
			}
			$techs = array();
			if (!empty($row['tech']) && is_array($row['tech'])) {
				foreach ($row['tech'] as $t_item) {
					$t_item = sanitize_text_field($t_item);
					if (in_array($t_item, $allowed_tech, true)) {
						$techs[] = $t_item;
					}
				}
			}
			$dbs = array();
			if (!empty($row['db']) && is_array($row['db'])) {
				foreach ($row['db'] as $d_item) {
					$d_item = sanitize_text_field($d_item);
					if (in_array($d_item, $allowed_db, true)) {
						$dbs[] = $d_item;
					}
				}
			}
			$other_apps[] = array(
				'tech' => $techs,
				'db'   => $dbs,
				'desc' => $desc,
			);
		}
	}

	if ($wp_count <= 0 && empty($other_apps)) {
		wp_send_json_error(array('message' => $s['err_min_one']), 400);
	}

	$extra_notes   = sanitize_textarea_field(wp_unslash($_POST['extra_notes'] ?? ''));
	$total_units   = $wp_count + count($other_apps);
	$monthly_net   = $total_units * 20;
	$yearly_net    = $monthly_net * 12;
	$monthly_gross = number_format($monthly_net * 1.255, 2, ',', ' ');
	$yearly_gross  = number_format($yearly_net * 1.255, 2, ',', ' ');

	$lines = array(
		'Uusi Web-hotelli / Sovellushostaus -tilaus (' . strtoupper($lang) . ')',
		str_repeat('=', 60),
		'',
		'YRITYKSEN TIEDOT:',
		'Yritys: ' . $company_name,
		'Y-tunnus: ' . $business_id,
		'Sähköposti: ' . $company_email,
		'Puhelin: ' . ($company_phone ?: '-'),
		'Osoite: ' . ($company_address ?: '-'),
		'',
		'VASTUUHENKILÖ:',
		'Nimi: ' . $person_name,
		'Rooli: ' . ($person_role ?: '-'),
		'Sähköposti: ' . $person_email,
		'Puhelin: ' . $person_phone,
		'',
		'WORDPRESS-ASENNUKSET:',
		'Määrä: ' . $wp_count . ' kpl (' . ($wp_count * 20) . ' € / kk ALV 0 %)',
		'Yleiset tietokannat: ' . (!empty($general_dbs) ? implode(', ', $general_dbs) : '-'),
		'Verkkotunnukset:',
		($wp_domains ?: '-'),
		'',
		'MUUT SOVELLUKSET (' . count($other_apps) . ' kpl, ' . (count($other_apps) * 20) . ' € / kk ALV 0 %):',
	);

	if (empty($other_apps)) {
		$lines[] = '- Ei muita sovelluksia';
	} else {
		foreach ($other_apps as $idx => $app) {
			$lines[] = '';
			$lines[] = 'Sovellus #' . ($idx + 1) . ':';
			$lines[] = '  Teknologia: ' . (!empty($app['tech']) ? implode(', ', $app['tech']) : 'Ei valittu');
			$lines[] = '  Tietokannat: ' . (!empty($app['db']) ? implode(', ', $app['db']) : 'Ei valittu');
			$lines[] = '  Kuvaus: ' . $app['desc'];
		}
	}

	$lines[] = '';
	$lines[] = 'HINTA-ARVIO:';
	$lines[] = 'Yksiköitä yhteensä: ' . $total_units . ' kpl × 20 € / kk (ALV 0 %)';
	$lines[] = 'Kuukausihinta (ALV 0 %): ' . $monthly_net . ' € / kk (sis. ALV 25,5 %: ' . $monthly_gross . ' € / kk)';
	$lines[] = 'Vuosilaskutus (ALV 0 %): ' . $yearly_net . ' € / vuosi (sis. ALV 25,5 %: ' . $yearly_gross . ' € / vuosi)';
	$lines[] = '';
	$lines[] = 'DNS & EHDOT:';
	$lines[] = 'Asiakas vahvistanut ulkoisen nimipalvelun / DNS A-tietueen ohjauksen: Kyllä';
	$lines[] = 'Toimitusehdot & tietosuojaseloste hyväksytty: Kyllä';
	$lines[] = '';
	$lines[] = 'LISÄTIEDOT:';
	$lines[] = ($extra_notes ?: '-');

	$admin_email = get_option('admin_email');
	$subject     = sprintf('[i4ware Web-hotelli] Tilaus: %s (%d kpl, %d €/kk ALV 0%%)', $company_name, $total_units, $monthly_net);
	$headers     = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $person_name . ' <' . $person_email . '>',
	);

	$sent = wp_mail($admin_email, $subject, implode("\n", $lines), $headers);
	if (!$sent) {
		wp_send_json_error(array('message' => $s['err_generic']), 500);
	}

	wp_send_json_success(array('message' => $s['success_msg']));
}
