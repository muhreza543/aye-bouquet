<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSampleSeeder extends Seeder
{
    public function run(): void
    {
        $catSatin = Category::where('slug', 'buket-satin')->first();
        $catArtif = Category::where('slug', 'buket-artificial')->first();
        $catSnack = Category::where('slug', 'buket-snack')->first();
        $catUang  = Category::where('slug', 'buket-uang')->first();
        $catKupu  = Category::where('slug', 'buket-kupu-kupu')->first();

        if (!$catSatin || !$catSnack || !$catArtif || !$catUang) {
            return;
        }

        $products = [
            // ==========================================
            // KATEGORI 1: BUKET BUNGA SATIN
            // ==========================================
            [
                'category_id' => $catSatin->id,
                'name' => 'Buket Mawar Satin Glitter Merah Jumbo',
                'slug' => 'buket-mawar-satin-glitter-merah-jumbo',
                'description' => 'Sajikan keanggunan abadi dengan Buket Mawar Satin Glitter Merah Jumbo, mahakarya handmade artisanal dari bahan satin premium yang memancarkan pesona mewah. Setiap kelopak dirangkai dengan sentuhan glitter halus, menciptakan kilau elegan yang tak lekang oleh waktu. Sudah termasuk kartu ucapan gratis, buket ini sempurna untuk memperindah momen wisuda, ulang tahun, atau pernikahan, memberikan kesan hadiah yang personal, estetik, dan bernilai tinggi bagi orang tersayang.',
                'price' => 185000,
                'cost_price' => 75000,
                'stock' => 12,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/satin-glitter-red-jumbo.jpg',
                'tags' => 'Buket Satin, Ulang Tahun, Hari Ibu, Pernikahan, Best Seller, Aesthetic',
                'variations' => [
                    'Warna Wrapping' => ['Black Mesh Luxury', 'Rose Gold', 'Milky White'],
                    'Pilihan Topper' => ['Happy Birthday', 'Happy Anniversary', 'Barakallah Fii Umrik'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['ulang_tahun', 'hari_ibu', 'pernikahan'],
            ],
            [
                'category_id' => $catSatin->id,
                'name' => 'Buket Mawar Satin Glitter Royal Blue Elegant',
                'slug' => 'buket-mawar-satin-glitter-royal-blue-elegant',
                'description' => 'Sajikan keanggunan abadi dengan Buket Mawar Satin Glitter Royal Blue Elegant, karya artisanal 100% handmade yang memancarkan pesona mewah. Terbuat dari pita satin premium berkualitas tinggi, buket ini tahan lama selamanya, sempurna untuk hadiah wisuda, ulang tahun, atau Valentine. Setiap helai dirangkai dengan penuh ketelitian, disertai gratis kartu ucapan personal. Nikmati sentuhan estetik dan bernilai seni tinggi dalam kemasan eksklusif seharga Rp 145.000, bukti cinta yang tak lekang oleh waktu.',
                'price' => 145000,
                'cost_price' => 55000,
                'stock' => 15,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/satin-glitter-royal-blue.jpg',
                'tags' => 'Buket Satin, Ulang Tahun, Wisuda, Valentine, Best Seller, Aesthetic',
                'variations' => [
                    'Pilihan Pita' => ['Navy Blue', 'Silver Satin', 'Gold Satin'],
                    'Kartu Ucapan' => ['Cetak Komputer', 'Tulis Tangan Florist'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['ulang_tahun', 'wisuda', 'valentine'],
            ],
            [
                'category_id' => $catSatin->id,
                'name' => 'Buket Mawar Satin Biru Glitter Special Gift',
                'slug' => 'buket-mawar-satin-biru-glitter-special-gift',
                'description' => 'Suguhkan keanggunan abadi lewat Buket Mawar Satin Biru Glitter Special Gift, kado eksklusif dari AYE Bouquet & Gift Pati. Setiap kelopak mawar satin premium dirangkai secara 100% handmade artisanal, memancarkan kilau glitter halus yang tak lekang oleh waktu. Hadiah ini sudah termasuk kartu ucapan gratis, menjadikannya pilihan sempurna untuk mengekspresikan cinta di momen spesial seperti wisuda atau ulang tahun. Dengan nuansa estetik dan kualitas terbaik, buket ini siap menjadi kenangan indah yang berharga.',
                'price' => 160000,
                'cost_price' => 65000,
                'stock' => 8,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/satin-blue-gift-pack.jpg',
                'tags' => 'Buket Satin, Ulang Tahun, Valentine, Wisuda, Aesthetic',
                'variations' => [
                    'Tulisan Selempang' => ['Happy Birthday', 'Happy Graduation', 'Happy Anniversary'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['ulang_tahun', 'valentine', 'wisuda'],
            ],
            [
                'category_id' => $catSatin->id,
                'name' => 'Buket Mawar Satin Merah Tiara Princess',
                'slug' => 'buket-mawar-satin-merah-tiara-princess',
                'description' => 'Sajikan keanggunan abadi dengan Buket Mawar Satin Merah Tiara Princess, masterpieces 100% handmade dari AYE Bouquet & Gift Pati. Dirangkai rapi menggunakan pita satin premium berkualitas tinggi yang tahan lama, buket ini memancarkan pesona romantis tanpa perlu perawatan bunga segar. Setiap helai dikerjakan dengan cermat oleh perangkai bunga berpengalaman, dilengkapi kartu ucapan gratis untuk menyempurnakan pesan hati Anda. Pilihan sempurna untuk hadiah ulang tahun, wisuda, valentine, atau pernikahan, memberikan kesan elegan dan penuh perhatian di momen spesial Anda.',
                'price' => 195000,
                'cost_price' => 80000,
                'stock' => 10,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/satin-glitter-red-crown.jpg',
                'tags' => 'Buket Satin, Ulang Tahun, Pernikahan, Valentine, Wisuda, Best Seller',
                'variations' => [
                    'Aksen Mahkota' => ['Tiara Silver Kristal', 'Tiara Gold Kristal'],
                    'Warna Bunga' => ['Merah Marun', 'Merah Cabe', 'Dusty Pink'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['ulang_tahun', 'pernikahan', 'valentine', 'wisuda'],
            ],
            [
                'category_id' => $catSatin->id,
                'name' => 'Buket Mawar Satin Glitter Midnight Blue & Butterfly',
                'slug' => 'buket-mawar-satin-glitter-midnight-blue-butterfly',
                'description' => 'Tampilkan kesan elegan dengan Buket Mawar Satin Glitter Midnight Blue & Butterfly yang dirancang khusus untuk memanjakan mata. Dibuat 100% handmade oleh artisan kami, setiap kelopak satin premium dihiasi glitter halus dan aksen kupu-kupu yang memberikan sentuhan magis sekaligus awet selamanya. Gratis kartu ucapan personal membuat hadiah ini semakin bermakna. Pilihan sempurna untuk wisuda, ulang tahun, atau Valentine dengan harga terjangkau Rp 150.000.',
                'price' => 150000,
                'cost_price' => 60000,
                'stock' => 14,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/satin-glitter-midnight-blue.jpg',
                'tags' => 'Buket Satin, Ulang Tahun, Wisuda, Valentine, Aesthetic',
                'variations' => [
                    'Warna Kupu-kupu' => ['Silver Hologram', 'Gold Luxury', 'Blue Pearl'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['ulang_tahun', 'wisuda', 'valentine'],
            ],

            // ==========================================
            // KATEGORI 2: BUKET BUNGA ARTIFICIAL
            // ==========================================
            [
                'category_id' => $catArtif->id,
                'name' => 'Buket Artificial Soft Lilac & Rose Pastels Butterfly',
                'slug' => 'buket-artificial-soft-lilac-rose-pastels-butterfly',
                'description' => 'Hadirkan keanggunan abadi dengan Buket Artificial Soft Lilac & Rose Pastels Butterfly, perpaduan bunga tiruan impor bernuansa pastel yang lembut dan tahan lama. Setiap helai dikerjakan 100% handmade secara artisanal, menampilkan detail presisi yang memukau mata. Buket ini sudah termasuk kartu ucapan gratis, menjadikannya hadiah sempurna untuk momen spesial seperti wisuda, seminar proposal, atau ulang tahun. Dengan harga terjangkau, berikan sentuhan estetik yang hangat dan penuh makna bagi orang tersayang.',
                'price' => 135000,
                'cost_price' => 55000,
                'stock' => 15,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/artif-soft-lilac-rose-butterfly.jpg',
                'tags' => 'Buket Artificial, Wisuda, Sempro, Ulang Tahun, Aesthetic',
                'variations' => [
                    'Pilihan Pita' => ['Lavender Purple', 'Soft Pink', 'Milky White'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'sempro', 'ulang_tahun'],
            ],
            [
                'category_id' => $catArtif->id,
                'name' => 'Buket Artificial Pink Lily & Gerbera Super Bloom',
                'slug' => 'buket-artificial-pink-lily-gerbera-super-bloom',
                'description' => 'Sajikan keanggunan abadi dengan Buket Artificial Pink Lily & Gerbera Super Bloom, perpaduan pastel lembut yang dirancang khusus untuk momen berharga seperti wisuda, ulang tahun, atau Hari Ibu. Setiap kelopak dibentuk secara 100% handmade oleh artisan kami, memastikan detail sempurna dan tekstur premium yang tahan lama tanpa layu. Hadiah estetik ini sudah termasuk gratis kartu ucapan personal, menjadikannya pilihan elegan berkualitas tinggi untuk mengekspresikan kasih sayang Anda.',
                'price' => 175000,
                'cost_price' => 72000,
                'stock' => 12,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/artif-pink-lily-gerbera-bloom.jpg',
                'tags' => 'Buket Artificial, Hari Ibu, Wisuda, Ulang Tahun, Valentine, Best Seller',
                'variations' => [
                    'Nuansa Warna' => ['Full Sakura Pink', 'Pink & White Mix'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['hari_ibu', 'wisuda', 'ulang_tahun', 'valentine'],
            ],
            [
                'category_id' => $catArtif->id,
                'name' => 'Buket Artificial Ocean Blue Lily & Daisy Pastel',
                'slug' => 'buket-artificial-ocean-blue-lily-daisy-pastel',
                'description' => 'Rasakan keindahan abadi dari Buket Artificial Ocean Blue Lily & Daisy Pastel, karya seni 100% handmade yang dirangkai dengan sentuhan artisanal penuh ketelitian. Dibuat dari bahan bunga tiruan impor berkualitas tinggi, nuansa biru laut dan pastel lembut ini tahan lama tanpa perlu perawatan rumit. Sudah termasuk free greeting card untuk melengkapi pesan hati Anda. Pilihan sempurna yang estetik dan bernilai tinggi untuk hadiah wisuda, ulang tahun, atau momen spesial lainnya.',
                'price' => 165000,
                'cost_price' => 68000,
                'stock' => 10,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/artif-ocean-blue-lily-daisy.jpg',
                'tags' => 'Buket Artificial, Wisuda, Ulang Tahun, Valentine, Aesthetic',
                'variations' => [
                    'Warna Wrapping' => ['Ocean Blue', 'White Frosting'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'ulang_tahun', 'valentine'],
            ],
            [
                'category_id' => $catArtif->id,
                'name' => 'Buket Meja Artificial Pink Blossom & Greeting Board',
                'slug' => 'buket-meja-artificial-pink-blossom-greeting-board',
                'description' => 'Suguhkan keanggunan abadi dengan Buket Meja Artificial Pink Blossom & Greeting Board. Dirangkai 100% handmade oleh artisan kami, bunga tiruan impor bernuansa pastel lembut ini menawarkan estetika tahan lama tanpa perlu perawatan khusus. Dilengkapi gratis kartu ucapan, buket ini adalah pilihan sempurna untuk menghangatkan momen spesial seperti wisuda atau ulang tahun, menjadikannya hadiah penuh perhatian yang memikat di setiap sudut meja.',
                'price' => 185000,
                'cost_price' => 78000,
                'stock' => 8,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/artif-meja-pink-khotmil-quran.jpg',
                'tags' => 'Buket Artificial, Ulang Tahun, Pernikahan, Aesthetic, Best Seller',
                'variations' => [
                    'Tulisan Papan Ucapan' => ['Barakallah Fii Khotmil Quran', 'Happy Birthday', 'Happy Graduation', 'Custom Request'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['ulang_tahun', 'pernikahan'],
            ],
            [
                'category_id' => $catArtif->id,
                'name' => 'Twin Buket Artificial Pastel Lily (Ocean Blue & Sakura Pink)',
                'slug' => 'twin-buket-artificial-pastel-lily-blue-pink',
                'description' => 'Sajikan keanggunan abadi dengan Twin Buket Artificial Pastel Lily, perpaduan sempurna antara Ocean Blue dan Sakura Pink yang dipetik langsung dari sentuhan tangan artisanal kami. Terbuat dari bahan bunga tiruan impor berkualitas tinggi, buket ini menawarkan keindahan pastel lembut yang tahan lama tanpa perlu perawatan rumit. Setiap detail dikerjakan dengan cermat untuk memastikan estetika maksimal, lengkap dengan kartu ucapan gratis sebagai pelengkap pesan hati Anda. Pilihan ideal untuk wisuda, ulang tahun, atau momen berharga lainnya, tersedia eksklusif di AYE Bouquet & Gift Pati dengan harga terjangkau.',
                'price' => 195000,
                'cost_price' => 82000,
                'stock' => 10,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/artif-twin-pastel-blue-pink.jpg',
                'tags' => 'Buket Artificial, Wisuda, Valentine, Pernikahan, Best Seller',
                'variations' => [
                    'Pilihan Varian' => ['Paket Sepasang (Blue & Pink)', 'Satuan Ocean Blue', 'Satuan Sakura Pink'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'valentine', 'pernikahan'],
            ],

            // ==========================================
            // KATEGORI 3: BUKET SNACK & COKELAT
            // ==========================================
            [
                'category_id' => $catSnack->id,
                'name' => 'Twin Buket Snack Chitato & Oreo Khaki Ceria',
                'slug' => 'twin-buket-snack-chitato-oreo-khaki-ceria',
                'description' => 'Suguhkan kebahagiaan sederhana lewat Twin Buket Snack Chitato & Oreo dengan nuansa khaki ceria yang estetik. Dirangkai secara artisanal 100% handmade dari bahan berkualitas, buket ini jadi kado unik yang hangat dan berkesan. Sudah termasuk gratis kartu ucapan, membuatnya siap dikirim untuk momen spesial seperti wisuda, sempro, atau ulang tahun. Nikmati kehangatan rasa dan tampilan memikat seharga Rp 65.000, pilihan sempurna untuk berbagi senyum.',
                'price' => 65000,
                'cost_price' => 32000,
                'stock' => 20,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/snack-twin-chitato-oreo.jpg',
                'tags' => 'Buket Snack, Wisuda, Sempro, Ulang Tahun, Aesthetic',
                'variations' => [
                    'Tema Rasa Snack' => ['Gurih & Manis Mix', 'Full Cokelat Manis'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'sempro', 'ulang_tahun'],
            ],
            [
                'category_id' => $catSnack->id,
                'name' => 'Mega Buket Cokelat SilverQueen & Cadbury Dairy Milk Blue Floral',
                'slug' => 'mega-buket-cokelat-silverqueen-cadbury-dairy-milk-blue-floral',
                'description' => 'Sajikan kejutan manis dengan Mega Buket Cokelat SilverQueen & Cadbury Dairy Milk Blue Floral yang dirangkai secara artisanal 100% handmade oleh tim AYE Bouquet. Perpaduan cokelat premium dengan sentuhan floral biru elegan ini menjamin kesan mewah dan hangat. Sudah termasuk kartu ucapan gratis, buket ini sempurna untuk momen wisuda, ulang tahun, atau valentine. Hadirkan senyum bahagia dengan hadiah estetik bernilai tinggi di Pati.',
                'price' => 275000,
                'cost_price' => 135000,
                'stock' => 7,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/snack-silverqueen-cadbury-mega.jpg',
                'tags' => 'Buket Snack, Valentine, Ulang Tahun, Wisuda, Pernikahan, Best Seller',
                'variations' => [
                    'Komposisi Cokelat' => ['Mix SilverQueen & Cadbury', 'Full SilverQueen'],
                    'Warna Wrapping' => ['Baby Blue Soft', 'Milky White', 'Lilac Pastel'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['valentine', 'ulang_tahun', 'wisuda', 'pernikahan'],
            ],

            // ==========================================
            // KATEGORI 4: BUKET UANG (MONEY BOUQUET)
            // ==========================================
            [
                'category_id' => $catUang->id,
                'name' => 'Buket Uang Wisuda Pecahan 50 Ribu Boneka Teddy Bear',
                'slug' => 'buket-uang-wisuda-50k-teddy-bear',
                'description' => 'Sugesti kebahagiaan dan keberkahan hadir dalam Buket Uang Wisuda Pecahan 50 Ribu yang dihiasi boneka beruang teddy imut. Dibuat 100% handmade dengan detail presisi, setiap lembar uang dirapikan dalam bingkai cellophane transparan yang memancarkan kesan mewah dan rapi. Bahan berkualitas tinggi menjamin tampilan elegan, lengkap dengan kartu ucapan gratis untuk menyempurnakan pesan hati. Pilihan sempurna untuk hadiah wisuda, ulang tahun, atau momen spesial lainnya yang meninggalkan kesan hangat dan berkesan.',
                'price' => 350000,
                'cost_price' => 310000,
                'stock' => 10,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/uang-50k-teddy-wisuda.jpg',
                'tags' => 'Buket Uang, Wisuda, Sempro, Ulang Tahun, Best Seller',
                'variations' => [
                    'Pecahan Uang' => ['Rp 50.000', 'Rp 100.000'],
                    'Warna Pita & Wrapping' => ['Hitam Smokey', 'Navy Blue', 'Maroon'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'sempro', 'ulang_tahun'],
            ],
            [
                'category_id' => $catUang->id,
                'name' => 'Buket Uang Ungu Pecahan 10 Ribu & SilverQueen Graduation',
                'slug' => 'buket-uang-ungu-10k-silverqueen-graduation',
                'description' => 'Sajikan kebanggaan wisuda dengan Buket Uang Ungu Pecahan 10 Ribu & SilverQueen, paduan harmonis antara nuansa anggun ungu dan sentuhan perak yang elegan. Setiap helai bunga dan lipatan uang dikerjakan 100% handmade oleh tangan artisanal kami, memastikan detail rapi, berkualitas, dan berkesan. Sudah termasuk free greeting card untuk menyempurnakan pesan hati. Hadiah unik ini menjadi pilihan sempurna untuk momen spesial seperti wisuda, ulang tahun, atau valentine, memberikan nilai lebih yang tak terlupakan bagi orang tersayang.',
                'price' => 195000,
                'cost_price' => 165000,
                'stock' => 12,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/uang-10k-silverqueen-wisuda.jpg',
                'tags' => 'Buket Uang, Buket Snack, Wisuda, Sempro, Ulang Tahun, Valentine',
                'variations' => [
                    'Pilihan Cokelat' => ['SilverQueen Cashew', 'SilverQueen Almond'],
                    'Warna Wrapping' => ['Hitam Gold', 'Ungu Lilac'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'sempro', 'ulang_tahun', 'valentine'],
            ],
            [
                'category_id' => $catUang->id,
                'name' => 'Buket Uang Cokelat Pecahan 5 Ribu Karakter Wisuda',
                'slug' => 'buket-uang-cokelat-5k-karakter-wisuda',
                'description' => 'Sajikan kekaguman dalam lencana cokelat hangat dengan Buket Uang Cokelat Pecahan 5 Ribu Karakter Wisuda. Setiap lembar uang dilipat dengan ketelitian tinggi oleh tangan terampil kami, menjamin hasil artisanal yang rapi dan berkelas. Dibalut cellophane transparan yang elegan, buket ini hadir lengkap dengan kartu ucapan gratis untuk mempererat makna. Hadiah fungsional ini sempurna untuk merayakan momen wisuda, ulang tahun, atau apresiasi spesial, menghadirkan kehangatan visual sekaligus nilai nyata yang tak terlupakan bagi orang tercinta.',
                'price' => 135000,
                'cost_price' => 110000,
                'stock' => 15,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/uang-5k-karakter-wisuda.jpg',
                'tags' => 'Buket Uang, Wisuda, Sempro, Ulang Tahun, Aesthetic',
                'variations' => [
                    'Karakter Wisuda' => ['Wisudawan Cowok', 'Wisudawati Cewek Hijab'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'sempro', 'ulang_tahun'],
            ],
            [
                'category_id' => $catUang->id,
                'name' => 'Buket Uang Mawar Merah Pecahan 20 Ribu Jumbo Bloom',
                'slug' => 'buket-uang-mawar-merah-20k-jumbo-bloom',
                'description' => 'Ubah momen berharga menjadi kenangan abadi dengan Buket Uang Mawar Merah Pecahan 20 Ribu Jumbo Bloom. Setiap kelopak bunga, lipatan uang, dan ikatan pita dirangkai secara 100% handmade artisanal oleh perangkai bunga kami, memastikan detail estetik yang rapi dan mewah. Dibuat dari bahan berkualitas tinggi yang tahan lama, buket ini sudah termasuk kartu ucapan gratis untuk sentuhan personal ekstra. Sangat cocok sebagai hadiah eksklusif untuk wisuda, ulang tahun, atau valentine, menjadikannya pilihan sempurna yang memadukan nilai praktis dengan keindahan visual yang memikat hati.',
                'price' => 420000,
                'cost_price' => 380000,
                'stock' => 6,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/uang-20k-mawar-merah-bloom.jpg',
                'tags' => 'Buket Uang, Pernikahan, Hari Ibu, Ulang Tahun, Valentine, Best Seller',
                'variations' => [
                    'Warna Bunga Pusat' => ['Merah Marun', 'Pink Pastel', 'Putih Mutiara'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['pernikahan', 'hari_ibu', 'ulang_tahun', 'valentine'],
            ],
            [
                'category_id' => $catUang->id,
                'name' => 'Buket Uang Pecahan 50 Ribu Korean Newspaper Style',
                'slug' => 'buket-uang-50k-korean-newspaper-style',
                'description' => 'Sajikan keanggunan unik dengan Buket Uang Pecahan 50 Ribu bertema Korean Newspaper Style, perpaduan sempurna antara estetika modern dan nilai praktis. Setiap detail dirangkai secara 100% handmade artisanal menggunakan bahan berkualitas tinggi, terbungkus rapi dalam cellophane transparan yang menonjolkan kemewahan. Bonus kartu ucapan gratis siap menambah sentuhan personal. Pilihan ideal untuk hadiah wisuda, ulang tahun, atau momen spesial lainnya, memberikan kesan elegan yang tak terlupakan.',
                'price' => 380000,
                'cost_price' => 340000,
                'stock' => 8,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/uang-50k-korean-newspaper.jpg',
                'tags' => 'Buket Uang, Wisuda, Ulang Tahun, Aesthetic, Best Seller',
                'variations' => [
                    'Tema Wrapping' => ['Vintage Newspaper White', 'Classic Black'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'ulang_tahun'],
            ],
            [
                'category_id' => $catUang->id,
                'name' => 'Kipas Buket Uang Pecahan 20 Ribu Super Jumbo Sunflower',
                'slug' => 'kipas-buket-uang-20k-super-jumbo-sunflower',
                'description' => 'Kirimkan kejutan tak terlupakan dengan Kipas Buket Uang Pecahan 20 Ribu Super Jumbo Sunflower, perpaduan simbol sukses dan bunga matahari yang cerah. Dibuat 100% handmade artisanal, setiap lipatan uang disusun rapi dalam bingkai cellophane transparan, menonjolkan detail dan kualitas premium. Sudah termasuk gratis kartu ucapan personal untuk menyempurnakan pesan hati Anda. Pilihan sempurna untuk momen berkesan seperti wisuda, ulang tahun, atau Hari Ibu, menjadikannya hadiah unik yang bernilai tinggi dan penuh makna.',
                'price' => 450000,
                'cost_price' => 405000,
                'stock' => 5,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/uang-20k-sunflower-fan-jumbo.jpg',
                'tags' => 'Buket Uang, Wisuda, Ulang Tahun, Hari Ibu, Best Seller',
                'variations' => [
                    'Aksen Bunga' => ['Sunflower Ceria', 'Mawar Pink Soft'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'ulang_tahun', 'hari_ibu'],
            ],

            // ==========================================
            // KATEGORI 3 (TAMBAHAN): BUKET SNACK SILVERQUEEN
            // ==========================================
            [
                'category_id' => $catSnack->id,
                'name' => 'Buket Snack SilverQueen 4 Bar Floral White Luxury',
                'slug' => 'buket-snack-silverqueen-4-bar-floral-white-luxury',
                'description' => 'Suguhkan keanggunan dengan Buket Snack SilverQueen 4 Bar Floral White Luxury, persembahan istimewa yang dirancang dengan penuh ketelitian. Setiap elemen disusun secara 100% handmade oleh artisan kami, memadukan cokelat premium SilverQueen dengan nuansa floral putih yang elegan dan bersih. Dibuat dari bahan berkualitas tinggi, buket ini hadir gratis kartu ucapan untuk menyempurnakan momen spesial Anda, mulai dari wisuda, ulang tahun, hingga Valentine. Menjadi pilihan best seller di AYE Bouquet & Gift Pati, hadiah ini menawarkan nilai estetika dan kehangatan yang tak ternilai.',
                'price' => 155000,
                'cost_price' => 85000,
                'stock' => 10,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/snack-silverqueen-4bar-floral-luxury.jpg',
                'tags' => 'Buket Snack, Buket Cokelat, Wisuda, Sempro, Ulang Tahun, Valentine, Best Seller',
                'variations' => [
                    'Varian SilverQueen' => ['Cashew Milk Chocolate', 'Almond', 'Mix Cashew & Almond'],
                    'Warna Pita' => ['Abu-abu Satin Luxury', 'Maroon', 'Dusty Pink'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['wisuda', 'sempro', 'ulang_tahun', 'valentine'],
            ],

            // ==========================================
            // KATEGORI 5: BUKET KUPU-KUPU (BUTTERFLY BOUQUET)
            // ==========================================
            [
                'category_id' => $catKupu ? $catKupu->id : 5,
                'name' => 'Buket Kupu-kupu Ungu Lilac Hologram Fairy LED Glowing',
                'slug' => 'buket-kupu-kupu-ungu-lilac-hologram-fairy-led',
                'description' => 'Bayangkan kemewahan malam dalam genggaman tangan dengan Buket Kupu-kupu Ungu Lilac Hologram Fairy LED Glowing. Setiap sayap kupu-kupu dijahit dengan presisi 100% handmade artisanal, memancarkan kilau hologram yang memukau saat lampu LED hangat menyala. Dibuat dari bahan berkualitas tinggi, buket ini dilengkapi gratis kartu ucapan personal, menjadikannya hadiah sempurna untuk wisuda, ulang tahun, atau momen romantis. Di AYE Bouquet & Gift, kami menghadirkan keajaiban estetik yang tak terlupakan hanya untuk Anda.',
                'price' => 125000,
                'cost_price' => 48000,
                'stock' => 15,
                'status' => 'preorder',
                'estimated_days' => '5 hari',
                'image' => '/storage/products/kupu-lilac-hologram-fairy-led.jpg',
                'tags' => 'Buket Kupu-kupu, LED, Aesthetic, Ulang Tahun, Wisuda, Sempro, Valentine, Best Seller',
                'variations' => [
                    'Mode Lampu LED' => ['Warm White Statis', 'Warm White Kedip', 'Rainbow'],
                    'Warna Kupu-kupu' => ['Ungu Lilac & Gold', 'Pink Pastel & Gold', 'Soft Blue'],
                ],
                'is_featured' => false,
                'is_ai_recommended' => true,
                'recommended_moments' => ['ulang_tahun', 'wisuda', 'sempro', 'valentine'],
            ],
        ];

        foreach ($products as $p) {
            Product::updateOrCreate(
                ['slug' => $p['slug']],
                $p
            );
        }
    }
}

