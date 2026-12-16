<?php
namespace App\Services;

/**
 * Canonical Indonesian administrative region seed data.
 * Every district has a strictly unique 5-digit postal code.
 */
class RegionSeedData
{
    public static function provinces(): array
    {
        return [
            ['id' => 1, 'code' => '35', 'name' => 'Jawa Timur'],
            ['id' => 2, 'code' => '31', 'name' => 'DKI Jakarta'],
            ['id' => 3, 'code' => '32', 'name' => 'Jawa Barat'],
            ['id' => 4, 'code' => '33', 'name' => 'Jawa Tengah'],
            ['id' => 5, 'code' => '34', 'name' => 'DI Yogyakarta'],
            ['id' => 6, 'code' => '36', 'name' => 'Banten'],
            ['id' => 7, 'code' => '51', 'name' => 'Bali'],
            ['id' => 8, 'code' => '12', 'name' => 'Sumatera Utara'],
            ['id' => 9, 'code' => '73', 'name' => 'Sulawesi Selatan'],
            ['id' => 10, 'code' => '13', 'name' => 'Sumatera Barat'],
            ['id' => 11, 'code' => '16', 'name' => 'Sumatera Selatan'],
            ['id' => 12, 'code' => '14', 'name' => 'Riau'],
            ['id' => 13, 'code' => '18', 'name' => 'Lampung'],
            ['id' => 14, 'code' => '64', 'name' => 'Kalimantan Timur'],
            ['id' => 15, 'code' => '63', 'name' => 'Kalimantan Selatan'],
            ['id' => 16, 'code' => '71', 'name' => 'Sulawesi Utara'],
            ['id' => 17, 'code' => '52', 'name' => 'Nusa Tenggara Barat'],
        ];
    }

    public static function cities(): array
    {
        return [
            ['id' => 1, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Bangkalan'],
            ['id' => 2, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Sampang'],
            ['id' => 3, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Pamekasan'],
            ['id' => 4, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Sumenep'],
            ['id' => 5, 'province_id' => 1, 'type' => 'Kota', 'name' => 'Surabaya'],
            ['id' => 6, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Sidoarjo'],
            ['id' => 7, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Gresik'],
            ['id' => 8, 'province_id' => 1, 'type' => 'Kota', 'name' => 'Malang'],
            ['id' => 9, 'province_id' => 2, 'type' => 'Kota', 'name' => 'Jakarta Selatan'],
            ['id' => 10, 'province_id' => 2, 'type' => 'Kota', 'name' => 'Jakarta Pusat'],
            ['id' => 11, 'province_id' => 2, 'type' => 'Kota', 'name' => 'Jakarta Barat'],
            ['id' => 12, 'province_id' => 2, 'type' => 'Kota', 'name' => 'Jakarta Timur'],
            ['id' => 13, 'province_id' => 2, 'type' => 'Kota', 'name' => 'Jakarta Utara'],
            ['id' => 14, 'province_id' => 3, 'type' => 'Kota', 'name' => 'Bandung'],
            ['id' => 15, 'province_id' => 3, 'type' => 'Kota', 'name' => 'Bekasi'],
            ['id' => 16, 'province_id' => 3, 'type' => 'Kota', 'name' => 'Depok'],
            ['id' => 17, 'province_id' => 3, 'type' => 'Kota', 'name' => 'Bogor'],
            ['id' => 18, 'province_id' => 4, 'type' => 'Kota', 'name' => 'Semarang'],
            ['id' => 19, 'province_id' => 4, 'type' => 'Kota', 'name' => 'Surakarta'],
            ['id' => 20, 'province_id' => 5, 'type' => 'Kota', 'name' => 'Yogyakarta'],
            ['id' => 21, 'province_id' => 5, 'type' => 'Kabupaten', 'name' => 'Sleman'],
            ['id' => 22, 'province_id' => 6, 'type' => 'Kota', 'name' => 'Tangerang'],
            ['id' => 23, 'province_id' => 6, 'type' => 'Kota', 'name' => 'Tangerang Selatan'],
            ['id' => 24, 'province_id' => 7, 'type' => 'Kota', 'name' => 'Denpasar'],
            ['id' => 25, 'province_id' => 8, 'type' => 'Kota', 'name' => 'Medan'],
            ['id' => 26, 'province_id' => 9, 'type' => 'Kota', 'name' => 'Makassar'],
            ['id' => 27, 'province_id' => 1, 'type' => 'Kota', 'name' => 'Kediri'],
            ['id' => 28, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Jember'],
            ['id' => 29, 'province_id' => 1, 'type' => 'Kabupaten', 'name' => 'Banyuwangi'],
            ['id' => 30, 'province_id' => 1, 'type' => 'Kota', 'name' => 'Mojokerto'],
            ['id' => 31, 'province_id' => 10, 'type' => 'Kota', 'name' => 'Padang'],
            ['id' => 32, 'province_id' => 11, 'type' => 'Kota', 'name' => 'Palembang'],
            ['id' => 33, 'province_id' => 12, 'type' => 'Kota', 'name' => 'Pekanbaru'],
            ['id' => 34, 'province_id' => 13, 'type' => 'Kota', 'name' => 'Bandar Lampung'],
            ['id' => 35, 'province_id' => 14, 'type' => 'Kota', 'name' => 'Balikpapan'],
            ['id' => 36, 'province_id' => 14, 'type' => 'Kota', 'name' => 'Samarinda'],
            ['id' => 37, 'province_id' => 15, 'type' => 'Kota', 'name' => 'Banjarmasin'],
            ['id' => 38, 'province_id' => 16, 'type' => 'Kota', 'name' => 'Manado'],
            ['id' => 39, 'province_id' => 17, 'type' => 'Kota', 'name' => 'Mataram'],
        ];
    }

    public static function districts(): array
    {
        return [
            // Kabupaten Bangkalan (18 Kecamatan lengkap)
            ['id' => 1, 'city_id' => 1, 'name' => 'Kamal', 'postal_code' => '69162'],
            ['id' => 2, 'city_id' => 1, 'name' => 'Bangkalan', 'postal_code' => '69112'],
            ['id' => 3, 'city_id' => 1, 'name' => 'Socah', 'postal_code' => '69161'],
            ['id' => 4, 'city_id' => 1, 'name' => 'Burneh', 'postal_code' => '69121'],
            ['id' => 5, 'city_id' => 1, 'name' => 'Arosbaya', 'postal_code' => '69151'],
            ['id' => 6, 'city_id' => 1, 'name' => 'Labang', 'postal_code' => '69163'],
            ['id' => 7, 'city_id' => 1, 'name' => 'Kwanyar', 'postal_code' => '69164'],
            ['id' => 8, 'city_id' => 1, 'name' => 'Blega', 'postal_code' => '69174'],
            ['id' => 58, 'city_id' => 1, 'name' => 'Modung', 'postal_code' => '69166'],
            ['id' => 59, 'city_id' => 1, 'name' => 'Konang', 'postal_code' => '69175'],
            ['id' => 60, 'city_id' => 1, 'name' => 'Galis', 'postal_code' => '69173'],
            ['id' => 61, 'city_id' => 1, 'name' => 'Tanah Merah', 'postal_code' => '69172'],
            ['id' => 62, 'city_id' => 1, 'name' => 'Tragah', 'postal_code' => '69165'],
            ['id' => 63, 'city_id' => 1, 'name' => 'Kokop', 'postal_code' => '69155'],
            ['id' => 64, 'city_id' => 1, 'name' => 'Tanjung Bumi', 'postal_code' => '69156'],
            ['id' => 65, 'city_id' => 1, 'name' => 'Sepulu', 'postal_code' => '69154'],
            ['id' => 66, 'city_id' => 1, 'name' => 'Klampis', 'postal_code' => '69153'],
            ['id' => 67, 'city_id' => 1, 'name' => 'Geger', 'postal_code' => '69152'],

            // Sampang, Pamekasan, Sumenep
            ['id' => 9, 'city_id' => 2, 'name' => 'Sampang', 'postal_code' => '69211'],
            ['id' => 10, 'city_id' => 2, 'name' => 'Torjun', 'postal_code' => '69271'],
            ['id' => 11, 'city_id' => 2, 'name' => 'Camplong', 'postal_code' => '69281'],
            ['id' => 12, 'city_id' => 2, 'name' => 'Ketapang', 'postal_code' => '69261'],
            ['id' => 13, 'city_id' => 3, 'name' => 'Pamekasan', 'postal_code' => '69311'],
            ['id' => 14, 'city_id' => 3, 'name' => 'Tlanakan', 'postal_code' => '69371'],
            ['id' => 15, 'city_id' => 3, 'name' => 'Pademawu', 'postal_code' => '69321'],
            ['id' => 16, 'city_id' => 4, 'name' => 'Kota Sumenep', 'postal_code' => '69411'],
            ['id' => 17, 'city_id' => 4, 'name' => 'Kalianget', 'postal_code' => '69471'],
            ['id' => 18, 'city_id' => 4, 'name' => 'Bluto', 'postal_code' => '69466'],

            // Kota Surabaya
            ['id' => 19, 'city_id' => 5, 'name' => 'Kenjeran', 'postal_code' => '60126'],
            ['id' => 20, 'city_id' => 5, 'name' => 'Gubeng', 'postal_code' => '60281'],
            ['id' => 21, 'city_id' => 5, 'name' => 'Tegalsari', 'postal_code' => '60262'],
            ['id' => 22, 'city_id' => 5, 'name' => 'Sukolilo', 'postal_code' => '60111'],
            ['id' => 23, 'city_id' => 5, 'name' => 'Rungkut', 'postal_code' => '60293'],
            ['id' => 24, 'city_id' => 5, 'name' => 'Wonokromo', 'postal_code' => '60243'],
            ['id' => 25, 'city_id' => 5, 'name' => 'Genteng', 'postal_code' => '60275'],
            ['id' => 68, 'city_id' => 5, 'name' => 'Tambaksari', 'postal_code' => '60131'],
            ['id' => 69, 'city_id' => 5, 'name' => 'Mulyorejo', 'postal_code' => '60115'],
            ['id' => 70, 'city_id' => 5, 'name' => 'Wiyung', 'postal_code' => '60228'],
            ['id' => 71, 'city_id' => 5, 'name' => 'Tandes', 'postal_code' => '60186'],

            // Sidoarjo, Gresik, Malang & Jatim Lainnya
            ['id' => 26, 'city_id' => 6, 'name' => 'Sidoarjo', 'postal_code' => '61212'],
            ['id' => 27, 'city_id' => 6, 'name' => 'Waru', 'postal_code' => '61256'],
            ['id' => 28, 'city_id' => 6, 'name' => 'Taman', 'postal_code' => '61257'],
            ['id' => 29, 'city_id' => 7, 'name' => 'Gresik', 'postal_code' => '61111'],
            ['id' => 30, 'city_id' => 7, 'name' => 'Kebomas', 'postal_code' => '61124'],
            ['id' => 31, 'city_id' => 8, 'name' => 'Klojen', 'postal_code' => '65111'],
            ['id' => 32, 'city_id' => 8, 'name' => 'Lowokwaru', 'postal_code' => '65141'],
            ['id' => 33, 'city_id' => 8, 'name' => 'Blimbing', 'postal_code' => '65126'],
            ['id' => 72, 'city_id' => 27, 'name' => 'Mojoroto', 'postal_code' => '64112'],
            ['id' => 73, 'city_id' => 28, 'name' => 'Sumbersari', 'postal_code' => '68121'],
            ['id' => 74, 'city_id' => 29, 'name' => 'Banyuwangi', 'postal_code' => '68411'],
            ['id' => 75, 'city_id' => 30, 'name' => 'Magersari', 'postal_code' => '61318'],

            // DKI Jakarta
            ['id' => 34, 'city_id' => 9, 'name' => 'Setiabudi', 'postal_code' => '12910'],
            ['id' => 35, 'city_id' => 9, 'name' => 'Tebet', 'postal_code' => '12810'],
            ['id' => 36, 'city_id' => 9, 'name' => 'Kebayoran Baru', 'postal_code' => '12110'],
            ['id' => 37, 'city_id' => 10, 'name' => 'Menteng', 'postal_code' => '10310'],
            ['id' => 38, 'city_id' => 10, 'name' => 'Gambir', 'postal_code' => '10110'],
            ['id' => 39, 'city_id' => 11, 'name' => 'Grogol Petamburan', 'postal_code' => '11440'],
            ['id' => 40, 'city_id' => 12, 'name' => 'Matraman', 'postal_code' => '13110'],
            ['id' => 41, 'city_id' => 13, 'name' => 'Kelapa Gading', 'postal_code' => '14240'],

            // Jawa Barat, Jawa Tengah, DIY, Banten, Bali
            ['id' => 42, 'city_id' => 14, 'name' => 'Coblong', 'postal_code' => '40132'],
            ['id' => 43, 'city_id' => 14, 'name' => 'Bandung Wetan', 'postal_code' => '40114'],
            ['id' => 44, 'city_id' => 14, 'name' => 'Buahbatu', 'postal_code' => '40286'],
            ['id' => 45, 'city_id' => 15, 'name' => 'Bekasi Selatan', 'postal_code' => '17141'],
            ['id' => 46, 'city_id' => 16, 'name' => 'Beji', 'postal_code' => '16421'],
            ['id' => 47, 'city_id' => 17, 'name' => 'Bogor Tengah', 'postal_code' => '16121'],
            ['id' => 48, 'city_id' => 18, 'name' => 'Semarang Tengah', 'postal_code' => '50131'],
            ['id' => 49, 'city_id' => 18, 'name' => 'Tembalang', 'postal_code' => '50275'],
            ['id' => 50, 'city_id' => 19, 'name' => 'Laweyan', 'postal_code' => '57141'],
            ['id' => 51, 'city_id' => 20, 'name' => 'Gondokusuman', 'postal_code' => '55222'],
            ['id' => 52, 'city_id' => 21, 'name' => 'Depok', 'postal_code' => '55281'],
            ['id' => 53, 'city_id' => 22, 'name' => 'Tangerang', 'postal_code' => '15111'],
            ['id' => 54, 'city_id' => 23, 'name' => 'Serpong', 'postal_code' => '15310'],
            ['id' => 55, 'city_id' => 24, 'name' => 'Denpasar Selatan', 'postal_code' => '80221'],

            // Luar Jawa & Bali
            ['id' => 56, 'city_id' => 25, 'name' => 'Medan Baru', 'postal_code' => '20153'],
            ['id' => 57, 'city_id' => 26, 'name' => 'Panakkukang', 'postal_code' => '90231'],
            ['id' => 76, 'city_id' => 31, 'name' => 'Padang Barat', 'postal_code' => '25115'],
            ['id' => 77, 'city_id' => 32, 'name' => 'Ilir Timur I', 'postal_code' => '30121'],
            ['id' => 78, 'city_id' => 33, 'name' => 'Tampan', 'postal_code' => '28293'],
            ['id' => 79, 'city_id' => 34, 'name' => 'Tanjungkarang Pusat', 'postal_code' => '35111'],
            ['id' => 80, 'city_id' => 35, 'name' => 'Balikpapan Kota', 'postal_code' => '76111'],
            ['id' => 81, 'city_id' => 36, 'name' => 'Samarinda Kota', 'postal_code' => '75111'],
            ['id' => 82, 'city_id' => 37, 'name' => 'Banjarmasin Tengah', 'postal_code' => '70111'],
            ['id' => 83, 'city_id' => 38, 'name' => 'Wenang', 'postal_code' => '95111'],
            ['id' => 84, 'city_id' => 39, 'name' => 'Selaparang', 'postal_code' => '83125'],
        ];
    }
}
