<?php
/**
 * VIRGOL Modules - Iran provinces/cities dataset (VGL-050).
 *
 * Curated dataset: all 31 provinces with their major cities (delivery-relevant).
 * Filterable through `virgol/modules/geo_data`.
 *
 * @package VIRGOL\Modules\Data
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Iran geographic dataset.
 */
final class IranGeo {

	/**
	 * Province -> cities (delivery coverage).
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function data(): array {
		$data = array(
			'تهران'          => array( 'تهران', 'کرج', 'اسلامشهر', 'شهریار', 'پاکدشت', 'شمیرانات', 'ورامین', 'رباط‌کریم', 'قدس', 'ملارد' ),
			'اصفهان'         => array( 'اصفهان', 'کاشان', 'نجف‌آباد', 'خمینی‌شهر', 'سپاهان‌شهر', 'شهرضا', 'فولادشهر', 'زرین‌شهر' ),
			'خراسان رضوی'    => array( 'مشهد', 'نیشابور', 'سبزوار', 'تربت حیدریه', 'قوچان', 'کاشمر', 'گناباد', 'تربت جام' ),
			'فارس'           => array( 'شیراز', 'مرودشت', 'کازرون', 'جهرم', 'لار', 'فسا', 'داراب', 'آباده', 'سپیدان' ),
			'خوزستان'        => array( 'اهواز', 'آبادان', 'خرمشهر', 'دزفول', 'اندیمشک', 'ماهشهر', 'بهبهان', 'شوشتر', 'مسجدسلیمان' ),
			'آذربایجان شرقی' => array( 'تبریز', 'مراغه', 'مرند', 'اهر', 'میانه', 'بناب', 'جلفا', 'شبستر' ),
			'آذربایجان غربی' => array( 'ارومیه', 'خوی', 'میاندوآب', 'ماهاباد', 'بوکان', 'سلماس', 'پیرانشهر', 'نقده' ),
			'کرمانشاه'       => array( 'کرمانشاه', 'اسلام‌آباد غرب', 'سنقر', 'هرسین', 'کنگاور', 'جوانرود', 'قصر شیرین' ),
			'گیلان'          => array( 'رشت', 'بندر انزلی', 'لاهیجان', 'لنگرود', 'آستارا', 'تالش', 'فومن', 'رودسر' ),
			'مازندران'       => array( 'ساری', 'آمل', 'بابل', 'نوشهر', 'چالوس', 'قائم‌شهر', 'تنکابن', 'نور', 'محمودآباد', 'بابلسر' ),
			'سیستان و بلوچستان' => array( 'زاهدان', 'زابل', 'ایرانشهر', 'چابهار', 'خاش', 'سراوان', 'نیک‌شهر' ),
			'کرمان'          => array( 'کرمان', 'رفسنجان', 'سیرجان', 'جیرفت', 'بم', 'زاهدان‌شهر', 'ماهان', 'بردسیر' ),
			'هرمزگان'        => array( 'بندرعباس', 'میناب', 'بندر لنگه', 'کیش', 'قشم', 'جاسک', 'حاجی‌آباد' ),
			'قزوین'          => array( 'قزوین', 'تاکستان', 'بوئین‌زهرا', 'الوند', 'آبیک' ),
			'قم'             => array( 'قم' ),
			'البرز'          => array( 'کرج', 'هشتگرد', 'نظرآباد', 'ماهدشت', 'فردیس', 'اندیشه' ),
			'اردبیل'         => array( 'اردبیل', 'پارس‌آباد', 'مشگین‌شهر', 'خلخال', 'گرمی', 'نمین' ),
			'یزد'            => array( 'یزد', 'میبد', 'اردکان', 'بافق', 'تفت', 'ابرکوه', 'مهریز' ),
			'همدان'          => array( 'همدان', 'ملایر', 'نهاوند', 'تویسرکان', 'کبودرآهنگ', 'اسدآباد' ),
			'زنجان'          => array( 'زنجان', 'ابهر', 'خرمدره', 'قیدار', 'ماه‌نشان' ),
			'مرکزی'          => array( 'اراک', 'ساوه', 'خمین', 'محلات', 'دلیجان', 'کمیجان' ),
			'لرستان'         => array( 'خرم‌آباد', 'بروجرد', 'دورود', 'الشتر', 'کوهدشت', 'الیگودرز' ),
			'بوشهر'          => array( 'بوشهر', 'برازجان', 'گناوه', 'دیلم', 'کنگان', 'عسلویه', 'جم' ),
			'کردستان'        => array( 'سنندج', 'سقز', 'مریوان', 'بانه', 'قروه', 'کامیاران', 'بیجار' ),
			'گلستان'         => array( 'گرگان', 'گنبد کاووس', 'علی‌آباد', 'آق‌قلا', 'کردکوی', 'بندر ترکمن', 'مینودشت' ),
			'سمنان'          => array( 'سمنان', 'شاهرود', 'دامغان', 'گرمسار', 'مهدی‌شهر', 'سرخه' ),
			'چهارمحال و بختیاری' => array( 'شهرکرد', 'بروجن', 'فارسان', 'لردگان', 'سامان' ),
			'کهگیلویه و بویراحمد' => array( 'یاسوج', 'دهدشت', 'گچساران', 'دوگنبدان', 'لیکک' ),
			'خراسان شمالی'   => array( 'بجنورد', 'شیروان', 'اسفراین', 'مانه و سملقان', 'جاجرم' ),
			'خراسان جنوبی'   => array( 'بیرجند', 'قائن', 'طبس', 'فردوس', 'نهبندان' ),
			'ایلام'          => array( 'ایلام', 'دهلران', 'مهران', 'آبدانان', 'ایوان' ),
		);

		/**
		 * Filter the geo dataset (extension point for custom coverage).
		 *
		 * @param array<string, array<int, string>> $data Province => cities.
		 */
		return apply_filters( 'virgol/modules/geo_data', $data );
	}

	/**
	 * Province list.
	 *
	 * @return array<int, string>
	 */
	public static function provinces(): array {
		return array_keys( self::data() );
	}

	/**
	 * Cities of one province.
	 *
	 * @param string $province Province name.
	 * @return array<int, string>
	 */
	public static function cities( string $province ): array {
		$data = self::data();

		return $data[ $province ] ?? array();
	}

	/**
	 * Whether a city belongs to a province.
	 *
	 * @param string $province Province.
	 * @param string $city     City.
	 */
	public static function has_city( string $province, string $city ): bool {
		return in_array( $city, self::cities( $province ), true );
	}
}
