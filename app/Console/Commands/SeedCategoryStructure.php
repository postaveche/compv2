<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Services\PricingService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SeedCategoryStructure extends Command
{
    protected $signature = 'categories:seed-structure {--update-existing : Also fill missing/empty SEO fields on matching existing categories}';
    protected $description = 'Creează structura completă de 7 categorii principale + subcategorii (RO + RU, titluri, meta, cuvinte cheie și descrieri complete), fără a șterge categoriile existente.';

    public function handle(): int
    {
        $updateExisting = (bool) $this->option('update-existing');
        $tree = $this->getStructure();

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($tree as $root) {
            $rootResult = $this->upsertCategory($root, '0', $updateExisting);
            $rootModel = $rootResult['model'];
            ${$rootResult['action']}++;

            foreach ($root['children'] ?? [] as $child) {
                $childResult = $this->upsertCategory($child, (string) $rootModel->id, $updateExisting, $root['name'], $root['name_ru']);
                ${$childResult['action']}++;
            }
        }

        PricingService::clearCache();

        $this->info("Structura categoriilor a fost procesată cu succes! Noi: {$created} | Actualizate: {$updated} | Existente sărite: {$skipped}");
        return 0;
    }

    private function upsertCategory(
        array $def,
        string $parentSubcat,
        bool $updateExisting,
        ?string $parentRo = null,
        ?string $parentRu = null
    ): array {
        $slug = $def['slug'];
        $existing = Category::where('slug', $slug)->first();

        if (!$existing) {
            // Also check case-insensitive name match under the same parent to avoid duplicates
            $existing = Category::where('subcat', $parentSubcat)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($def['name'])])
                ->first();
        }

        $fields = $this->buildFields($def, $parentRo, $parentRu);

        if ($existing) {
            if (!$updateExisting) {
                return ['model' => $existing, 'action' => 'skipped'];
            }

            $dirty = false;
            foreach ($fields as $col => $val) {
                if (empty($existing->{$col})) {
                    $existing->{$col} = $val;
                    $dirty = true;
                }
            }
            if ($dirty) {
                $existing->save();
                return ['model' => $existing, 'action' => 'updated'];
            }
            return ['model' => $existing, 'action' => 'skipped'];
        }

        $cat = new Category();
        $cat->name = $fields['name'];
        $cat->name_ru = $fields['name_ru'];
        $cat->slug = $slug;
        $cat->title_ro = $fields['title_ro'];
        $cat->title_ru = $fields['title_ru'];
        $cat->description = $fields['description'];
        $cat->description_ru = $fields['description_ru'];
        $cat->keywords = $fields['keywords'];
        $cat->keywords_ru = $fields['keywords_ru'];
        $cat->full_desc_ro = $fields['full_desc_ro'];
        $cat->full_desc_ru = $fields['full_desc_ru'];
        $cat->subcat = $parentSubcat;
        $cat->active = 1;
        $cat->save();

        return ['model' => $cat, 'action' => 'created'];
    }

    private function buildFields(array $def, ?string $parentRo = null, ?string $parentRu = null): array
    {
        $ro = $def['name'];
        $ru = $def['name_ru'];
        $hintRo = $def['hint_ro'] ?? $ro;
        $hintRu = $def['hint_ru'] ?? $ru;

        $titleRo = $def['title_ro'] ?? "{$ro} în Chișinău, Moldova — Prețuri și Garanție | Comp.MD";
        $titleRu = $def['title_ru'] ?? "{$ru} в Кишиневе, Молдова — Цены и Гарантия | Comp.MD";

        $descRo = mb_strimwidth(
            $def['description'] ?? "Cumpără {$ro} la preț avantajos în Chișinău, Moldova. {$hintRo} cu garanție oficială și consultanță profesională la Comp.MD.",
            0,
            252,
            '...'
        );
        $descRu = mb_strimwidth(
            $def['description_ru'] ?? "Купить {$ru} по выгодной цене в Кишиневе, Молдова. {$hintRu} с официальной гарантией и консультацией специалистов Comp.MD.",
            0,
            252,
            '...'
        );

        $kwRo = mb_strimwidth(
            $def['keywords'] ?? mb_strtolower("{$ro}, {$ro} chisinau, {$ro} moldova, cumpara {$ro}, pret {$ro}, comp.md"),
            0,
            252,
            ''
        );
        $kwRu = mb_strimwidth(
            $def['keywords_ru'] ?? mb_strtolower("{$ru}, {$ru} кишинев, {$ru} молдова, купить {$ru}, цена {$ru}, comp.md"),
            0,
            252,
            ''
        );

        $parentLineRo = $parentRo ? " din categoria <strong>{$parentRo}</strong>" : '';
        $parentLineRu = $parentRu ? " в разделе <strong>{$parentRu}</strong>" : '';

        $fullRo = "<p>În magazinul online <strong>Comp.MD</strong> găsești o gamă variată de <strong>{$ro}</strong>{$parentLineRo} pentru acasă, birou sau gaming — {$hintRo}.</p>"
            . "<p>Toate produsele beneficiază de <strong>garanție oficială</strong>, prețuri actualizate și suport tehnic profesionist din partea echipei IT Service Grup din Chișinău. Folosește filtrele de pe pagină pentru a compara rapid specificațiile și a alege modelul potrivit.</p>";

        $fullRu = "<p>В интернет-магазине <strong>Comp.MD</strong> представлен широкий выбор товаров категории <strong>{$ru}</strong>{$parentLineRu} для дома, офиса и игр — {$hintRu}.</p>"
            . "<p>На всю технику предоставляется <strong>официальная гарантия</strong>, актуальные цены и профессиональная консультация специалистов IT Service Grup в Кишиневе. Используйте фильтры на странице для быстрого подбора подходящей модели.</p>";

        return [
            'name' => $ro,
            'name_ru' => $ru,
            'title_ro' => $titleRo,
            'title_ru' => $titleRu,
            'description' => $descRo,
            'description_ru' => $descRu,
            'keywords' => $kwRo,
            'keywords_ru' => $kwRu,
            'full_desc_ro' => $fullRo,
            'full_desc_ru' => $fullRu,
        ];
    }

    private function getStructure(): array
    {
        return [
            [
                'name' => 'Laptopuri, PC & Console',
                'name_ru' => 'Ноутбуки, ПК и консоли',
                'slug' => 'laptopuri-pc-console',
                'hint_ro' => 'laptopuri office și gaming, calculatoare desktop, All-in-One PC, monitoare, console și tablete',
                'hint_ru' => 'офисные и игровые ноутбуки, настольные ПК, моноблоки All-in-One, мониторы, консоли и планшеты',
                'children' => [
                    [
                        'name' => 'Laptopuri',
                        'name_ru' => 'Ноутбуки',
                        'slug' => 'laptopuri',
                        'hint_ro' => 'modele pentru birou, studii, business și gaming de la Lenovo, HP, Acer, ASUS, Dell, Apple',
                        'hint_ru' => 'модели для офиса, учебы, бизнеса и игр от Lenovo, HP, Acer, ASUS, Dell, Apple',
                    ],
                    [
                        'name' => 'Calculatoare Desktop & Mini PC',
                        'name_ru' => 'Настольные ПК и Мини-ПК',
                        'slug' => 'calculatoare-desktop-mini-pc',
                        'hint_ro' => 'sisteme desktop brand, stații de lucru și Mini PC compacte pentru birou și acasă',
                        'hint_ru' => 'фирменные системные блоки, рабочие станции и компактные Мини-ПК для офиса и дома',
                    ],
                    [
                        'name' => 'All-in-One PC',
                        'name_ru' => 'Моноблоки All-in-One',
                        'slug' => 'all-in-one-pc',
                        'hint_ro' => 'calculatoare All-in-One elegante cu ecran integrat pentru birou modern și acasă',
                        'hint_ru' => 'элегантные моноблоки со встроенным экраном для современного офиса и дома',
                    ],
                    [
                        'name' => 'Monitoare & Suporturi',
                        'name_ru' => 'Мониторы и кронштейны',
                        'slug' => 'monitoare-suporturi',
                        'hint_ro' => 'monitoare IPS, VA, OLED, gaming 144Hz+, portabile și suporturi reglabile de birou',
                        'hint_ru' => 'мониторы IPS, VA, OLED, игровые 144Гц+, портативные модели и настольные кронштейны',
                    ],
                    [
                        'name' => 'Console Gaming',
                        'name_ru' => 'Игровые консоли',
                        'slug' => 'console-gaming',
                        'hint_ro' => 'console PlayStation, Xbox, Nintendo și accesorii originale',
                        'hint_ru' => 'консоли PlayStation, Xbox, Nintendo и оригинальные аксессуары',
                    ],
                    [
                        'name' => 'Tablete & eBook',
                        'name_ru' => 'Планшеты и электронные книги',
                        'slug' => 'tablete-ebook',
                        'hint_ro' => 'tablete Android, iPad și eBook readere pentru lectură, studii și divertisment',
                        'hint_ru' => 'планшеты Android, iPad и электронные книги для чтения, учебы и развлечений',
                    ],
                    [
                        'name' => 'Servere & Software',
                        'name_ru' => 'Серверы и ПО',
                        'slug' => 'servere-software',
                        'hint_ro' => 'servere Dell, Lenovo, opțiuni enterprise, licențe Windows, Office și antivirus Bitdefender',
                        'hint_ru' => 'серверы Dell, Lenovo, корпоративные решения, лицензии Windows, Office и антивирусы Bitdefender',
                    ],
                ],
            ],
            [
                'name' => 'Componente PC',
                'name_ru' => 'Комплектующие ПК',
                'slug' => 'componente-pc',
                'hint_ro' => 'procesoare, plăci de bază, memorie RAM, plăci video, SSD/HDD, carcase, surse și răcire',
                'hint_ru' => 'процессоры, материнские платы, оперативная память, видеокарты, SSD/HDD, корпуса, БП и охлаждение',
                'children' => [
                    [
                        'name' => 'Procesoare (CPU)',
                        'name_ru' => 'Процессоры (CPU)',
                        'slug' => 'procesoare-cpu',
                        'hint_ro' => 'procesoare Intel Core, Core Ultra și AMD Ryzen pentru orice buget și platformă',
                        'hint_ru' => 'процессоры Intel Core, Core Ultra и AMD Ryzen для любых задач и платформ',
                    ],
                    [
                        'name' => 'Plăci de bază',
                        'name_ru' => 'Материнские платы',
                        'slug' => 'placi-de-baza',
                        'hint_ro' => 'plăci de bază ASUS, Gigabyte, MSI, Biostar pentru socket Intel și AMD AM4/AM5',
                        'hint_ru' => 'материнские платы ASUS, Gigabyte, MSI, Biostar для сокетов Intel и AMD AM4/AM5',
                    ],
                    [
                        'name' => 'Memorie RAM',
                        'name_ru' => 'Оперативная память (RAM)',
                        'slug' => 'memorie-ram',
                        'hint_ro' => 'module DDR4, DDR5 și SO-DIMM pentru PC desktop și laptopuri',
                        'hint_ru' => 'модули DDR4, DDR5 и SO-DIMM для настольных компьютеров и ноутбуков',
                    ],
                    [
                        'name' => 'Plăci video (GPU)',
                        'name_ru' => 'Видеокарты (GPU)',
                        'slug' => 'placi-video-gpu',
                        'hint_ro' => 'plăci grafice NVIDIA GeForce RTX și AMD Radeon pentru gaming, randare și AI',
                        'hint_ru' => 'видеокарты NVIDIA GeForce RTX и AMD Radeon для игр, рендеринга и работы',
                    ],
                    [
                        'name' => 'SSD & HDD',
                        'name_ru' => 'Накопители SSD и HDD',
                        'slug' => 'ssd-hdd',
                        'hint_ro' => 'SSD M.2 NVMe, SATA, HDD interne 3.5"/2.5" și unități de stocare externe portabile',
                        'hint_ru' => 'SSD M.2 NVMe, SATA, внутренние HDD 3.5"/2.5" и внешние портативные накопители',
                    ],
                    [
                        'name' => 'Carcase PC',
                        'name_ru' => 'Корпусы для ПК',
                        'slug' => 'carcase-pc',
                        'hint_ro' => 'carcase ATX, Micro-ATX, Mini-ITX cu flux bun de aer și panou din sticlă securizată',
                        'hint_ru' => 'корпусы ATX, Micro-ATX, Mini-ITX с отличной вентиляцией и закаленным стеклом',
                    ],
                    [
                        'name' => 'Surse de alimentare (PSU)',
                        'name_ru' => 'Блоки питания (PSU)',
                        'slug' => 'surse-alimentare-psu',
                        'hint_ro' => 'surse certificate 80 Plus Bronze, Gold, Platinum, modulare și silențioase',
                        'hint_ru' => 'надежные блоки питания 80 Plus Bronze, Gold, Platinum, модульные и тихие',
                    ],
                    [
                        'name' => 'Sisteme de răcire',
                        'name_ru' => 'Системы охлаждения',
                        'slug' => 'sisteme-de-racire',
                        'hint_ro' => 'coolere CPU pe aer, răcire cu lichid AIO, ventilatoare carcasă și pastă termoconductoare',
                        'hint_ru' => 'воздушные кулеры CPU, СЖО (водяное охлаждение), корпусные вентиляторы и термопаста',
                    ],
                ],
            ],
            [
                'name' => 'Accesorii & Periferice',
                'name_ru' => 'Аксессуары и периферия',
                'slug' => 'accesorii-periferice',
                'hint_ro' => 'tastaturi, mouse-uri, căști, boxe, camere web, scaune gaming, genți, stick-uri USB și cabluri',
                'hint_ru' => 'клавиатуры, мыши, наушники, колонки, веб-камеры, игровые кресла, сумки, флешки и кабели',
                'children' => [
                    [
                        'name' => 'Tastaturi',
                        'name_ru' => 'Клавиатуры',
                        'slug' => 'tastaturi',
                        'hint_ro' => 'tastaturi mecanice, wireless, silențioase de birou și seturi tastatură + mouse',
                        'hint_ru' => 'механические, беспроводные, тихие офисные клавиатуры и комплекты клавиатура + мышь',
                    ],
                    [
                        'name' => 'Mouse-uri & Mousepad-uri',
                        'name_ru' => 'Мыши и коврики',
                        'slug' => 'mouse-mousepad',
                        'hint_ro' => 'mouse-uri ergonomice, wireless, gaming cu senzor precis și covorașe rezistente',
                        'hint_ru' => 'эргономичные, беспроводные, игровые мыши с точным сенсором и качественные коврики',
                    ],
                    [
                        'name' => 'Căști & Microfoane',
                        'name_ru' => 'Наушники и микрофоны',
                        'slug' => 'casti-microfoane',
                        'hint_ro' => 'căști cu fir, Bluetooth TWS, gaming cu microfon și microfoane pentru streaming/apeluri',
                        'hint_ru' => 'проводные и Bluetooth TWS наушники, игровые гарнитуры и микрофоны для стримов и звонков',
                    ],
                    [
                        'name' => 'Boxe & Acustică',
                        'name_ru' => 'Колонки и акустика',
                        'slug' => 'boxe-acustica',
                        'hint_ro' => 'sisteme audio 2.0, 2.1, 5.1, boxe de raft Edifier, Sven și boxe portabile',
                        'hint_ru' => 'акустические системы 2.0, 2.1, 5.1, полочная акустика Edifier, Sven и портативные колонки',
                    ],
                    [
                        'name' => 'Camere Web',
                        'name_ru' => 'Веб-камеры',
                        'slug' => 'camere-web',
                        'hint_ro' => 'camere web Full HD și 4K pentru conferințe online, birou și streaming',
                        'hint_ru' => 'веб-камеры Full HD и 4K для онлайн-конференций, офиса и стриминга',
                    ],
                    [
                        'name' => 'Gamepad-uri & Volane',
                        'name_ru' => 'Геймпады и рули',
                        'slug' => 'gamepad-volane',
                        'hint_ro' => 'controllere PC/console, joystick-uri și volane gaming cu pedale',
                        'hint_ru' => 'геймпады для ПК и консолей, джойстики и игровые рули с педалями',
                    ],
                    [
                        'name' => 'Scaune & Mese Gaming',
                        'name_ru' => 'Игровые кресла и столы',
                        'slug' => 'scaune-mese-gaming',
                        'hint_ro' => 'scaune ergonomice gaming/birou și birouri rezistente pentru setup-ul tău',
                        'hint_ru' => 'эргономичные игровые и офисные кресла, а также надежные геймерские столы',
                    ],
                    [
                        'name' => 'Genți, Rucsacuri & Accesorii Laptop',
                        'name_ru' => 'Сумки, рюкзаки и аксессуары для ноутбуков',
                        'slug' => 'genti-rucsacuri-accesorii-laptop',
                        'hint_ro' => 'genți și rucsacuri pentru laptop, standuri de răcire, încărcătoare și stații docking',
                        'hint_ru' => 'сумки и рюкзаки для ноутбуков, охлаждающие подставки, зарядные устройства и док-станции',
                    ],
                    [
                        'name' => 'USB Flash & Carduri memorie',
                        'name_ru' => 'USB-флешки и карты памяти',
                        'slug' => 'usb-flash-carduri-memorie',
                        'hint_ro' => 'stick-uri USB, carduri microSD, SDXC și cititoare de carduri de mare viteză',
                        'hint_ru' => 'USB-флешки, карты памяти microSD, SDXC и высокоскоростные кардридеры',
                    ],
                    [
                        'name' => 'Cabluri, Adaptoare & Hub-uri',
                        'name_ru' => 'Кабели, адаптеры и хабы',
                        'slug' => 'cabluri-adaptoare-huburi',
                        'hint_ro' => 'cabluri HDMI, DisplayPort, USB-C, SATA, adaptoare multiport PD, splittere și USB hub-uri',
                        'hint_ru' => 'кабели HDMI, DisplayPort, USB-C, SATA, многопортовые адаптеры PD, сплиттеры и USB-хабы',
                    ],
                    [
                        'name' => 'Alte accesorii',
                        'name_ru' => 'Прочие аксессуары',
                        'slug' => 'alte-accesorii',
                        'hint_ro' => 'accesorii utile IT, kituri de curățare, organizatoare de cabluri și gadget-uri de birou',
                        'hint_ru' => 'полезные IT-аксессуары, средства для чистки, органайзеры кабелей и офисные мелочи',
                    ],
                ],
            ],
            [
                'name' => 'Imprimante & Birotică',
                'name_ru' => 'Принтеры и оргтехника',
                'slug' => 'imprimante-birotica',
                'hint_ro' => 'imprimante, multifuncționale, scanere, cartușe, proiectoare, UPS-uri și echipament de birou',
                'hint_ru' => 'принтеры, МФУ, сканеры, картриджи, проекторы, ИБП и офисное оборудование',
                'children' => [
                    [
                        'name' => 'Imprimante & Multifuncționale',
                        'name_ru' => 'Принтеры и МФУ',
                        'slug' => 'imprimante-multifunctionale',
                        'hint_ro' => 'imprimante laser, inkjet CISS și multifuncționale Canon, HP, Epson, Xerox',
                        'hint_ru' => 'лазерные и струйные принтеры, МФУ с СНПЧ от Canon, HP, Epson, Xerox',
                    ],
                    [
                        'name' => 'Scanere & Copiatoare',
                        'name_ru' => 'Сканеры и копиры',
                        'slug' => 'scanere-copiatoare',
                        'hint_ro' => 'scanere de documente, copiatoare monocrom/color și plottere format mare',
                        'hint_ru' => 'документ-сканеры, монохромные и цветные копиры, широкоформатные плоттеры',
                    ],
                    [
                        'name' => 'Cartușe, Tonere & Cerneală',
                        'name_ru' => 'Картриджи, тонеры и чернила',
                        'slug' => 'cartuse-tonere-cerneala',
                        'hint_ro' => 'cartușe originale și compatibile, tonere, drum unit și cerneală pentru Canon, HP, Epson, Xerox',
                        'hint_ru' => 'оригинальные и совместимые картриджи, тонеры, фотобарабаны и чернила Canon, HP, Epson, Xerox',
                    ],
                    [
                        'name' => 'Proiectoare & Ecrane',
                        'name_ru' => 'Проекторы и экраны',
                        'slug' => 'proiectoare-ecrane',
                        'hint_ro' => 'proiectoare pentru birou/home cinema, ecrane de proiecție, suporturi și table interactive',
                        'hint_ru' => 'проекторы для офиса и кинотеатра, проекционные экраны, крепления и интерактивные доски',
                    ],
                    [
                        'name' => 'Hârtie & Echipament Birou',
                        'name_ru' => 'Бумага и офисное оборудование',
                        'slug' => 'hartie-echipament-birou',
                        'hint_ro' => 'hârtie foto și de birou, laminatoare, ghilotine, echipamente de legătorie și imprimare 3D',
                        'hint_ru' => 'офисная и фотобумага, ламинаторы, резаки, брошюровщики и оборудование для 3D-печати',
                    ],
                    [
                        'name' => 'UPS, Stabilizatoare & Prelungitoare',
                        'name_ru' => 'ИБП, стабилизаторы и сетевые фильтры',
                        'slug' => 'ups-stabilizatoare-prelungitoare',
                        'hint_ro' => 'surse neîntreruptibile APC/Sven/LogicPower, baterii UPS, stabilizatoare de tensiune și prelungitoare',
                        'hint_ru' => 'источники бесперебойного питания APC/Sven/LogicPower, батареи для ИБП, стабилизаторы и сетевые фильтры',
                    ],
                ],
            ],
            [
                'name' => 'Rețelistică & Securitate',
                'name_ru' => 'Сети и видеонаблюдение',
                'slug' => 'retelistica-securitate',
                'hint_ro' => 'routere Wi-Fi, Mesh, switch-uri, cabluri rețea, camere de supraveghere IP, NVR și Smart Home',
                'hint_ru' => 'Wi-Fi роутеры, Mesh-системы, коммутаторы, сетевые кабели, IP-камеры, NVR и Умный дом',
                'children' => [
                    [
                        'name' => 'Routere Wi-Fi & Mesh',
                        'name_ru' => 'Wi-Fi роутеры и Mesh-системы',
                        'slug' => 'routere-wifi-mesh',
                        'hint_ro' => 'routere Wi-Fi 6 / Wi-Fi 7, sisteme Mesh pentru acoperire completă în casă și birou',
                        'hint_ru' => 'роутеры Wi-Fi 6 / Wi-Fi 7 и Mesh-системы для стабильного покрытия дома и в офисе',
                    ],
                    [
                        'name' => 'Switch-uri & Access Points',
                        'name_ru' => 'Коммутаторы и точки доступа',
                        'slug' => 'switchuri-access-points',
                        'hint_ro' => 'switch-uri Gigabit/PoE, puncte de acces, range extendere și echipamente MikroTik',
                        'hint_ru' => 'гигабитные и PoE коммутаторы, точки доступа, усилители сигнала и оборудование MikroTik',
                    ],
                    [
                        'name' => 'Adaptoare & Cabluri Rețea',
                        'name_ru' => 'Сетевые адаптеры и кабели',
                        'slug' => 'adaptoare-cabluri-retea',
                        'hint_ro' => 'adaptoare Wi-Fi/LAN, Powerline, patch corduri, cablu UTP/FTP, conectori și scule rețea',
                        'hint_ru' => 'Wi-Fi/LAN адаптеры, Powerline, патч-корды, кабель UTP/FTP, коннекторы и инструмент',
                    ],
                    [
                        'name' => 'Supraveghere Video',
                        'name_ru' => 'Видеонаблюдение',
                        'slug' => 'supraveghere-video',
                        'hint_ro' => 'camere IP de exterior și interior, camere PTZ rotative, Wi-Fi smart și video recordere NVR',
                        'hint_ru' => 'уличные и внутренние IP-камеры, поворотные PTZ и Wi-Fi камеры, видеорегистраторы NVR',
                    ],
                    [
                        'name' => 'Smart Home',
                        'name_ru' => 'Умный дом',
                        'slug' => 'smart-home',
                        'hint_ro' => 'prize inteligente, iluminare LED smart, senzori, hub-uri și dispozitive smart pentru animale',
                        'hint_ru' => 'умные розетки, смарт-освещение, датчики, хабы и умные устройства для питомцев',
                    ],
                ],
            ],
            [
                'name' => 'Telefoane & Gadget-uri',
                'name_ru' => 'Телефоны и гаджеты',
                'slug' => 'telefoane-gadgeturi',
                'hint_ro' => 'smartphone-uri, ceasuri inteligente, accesorii mobile, baterii externe PowerBank și stații de alimentare',
                'hint_ru' => 'смартфоны, умные часы, аксессуары для телефонов, PowerBank и зарядные станции',
                'children' => [
                    [
                        'name' => 'Smartphone-uri',
                        'name_ru' => 'Смартфоны',
                        'slug' => 'smartphone-uri',
                        'hint_ro' => 'telefoane mobile moderne cu garanție oficială și livrare rapidă',
                        'hint_ru' => 'современные смартфоны с официальной гарантией и быстрой доставкой',
                    ],
                    [
                        'name' => 'Smart Watch & Brățări',
                        'name_ru' => 'Смарт-часы и браслеты',
                        'slug' => 'smartwatch-bratari',
                        'hint_ro' => 'ceasuri smart, brățări fitness și trackere inteligente pentru activitate zilnică',
                        'hint_ru' => 'умные часы, фитнес-браслеты и смарт-трекеры на каждый день',
                    ],
                    [
                        'name' => 'Accesorii Telefoane',
                        'name_ru' => 'Аксессуары для телефонов',
                        'slug' => 'accesorii-telefoane',
                        'hint_ro' => 'încărcătoare rapide USB-C/wireless, cabluri, suporturi auto și încărcătoare auto',
                        'hint_ru' => 'быстрые зарядные устройства USB-C/беспроводные, кабели, автодержатели и автозарядки',
                    ],
                    [
                        'name' => 'PowerBank & Stații de alimentare',
                        'name_ru' => 'PowerBank и зарядные станции',
                        'slug' => 'powerbank-statii-alimentare',
                        'hint_ro' => 'baterii externe PowerBank, stații portabile de energie, panouri solare și invertoare',
                        'hint_ru' => 'внешние аккумуляторы PowerBank, портативные зарядные станции, солнечные панели и инверторы',
                    ],
                ],
            ],
            [
                'name' => 'TV, Audio & Foto',
                'name_ru' => 'ТВ, аудио и фото',
                'slug' => 'tv-audio-foto',
                'hint_ro' => 'televizoare Smart TV, suporturi TV, soundbar-uri, boxe portabile, camere foto/video și drone',
                'hint_ru' => 'телевизоры Smart TV, кронштейны для ТВ, саундбары, портативная акустика, фото/видео и дроны',
                'children' => [
                    [
                        'name' => 'Televizoare & Suporturi TV',
                        'name_ru' => 'Телевизоры и кронштейны ТВ',
                        'slug' => 'televizoare-suporturi-tv',
                        'hint_ro' => 'televizoare Smart TV 4K/QLED/OLED, suporturi de perete, tavan, standuri TV și mediaplayere',
                        'hint_ru' => 'телевизоры Smart TV 4K/QLED/OLED, настенные и потолочные кронштейны, стойки и медиаплееры',
                    ],
                    [
                        'name' => 'Soundbar & Boxe Portabile',
                        'name_ru' => 'Саундбары и портативные колонки',
                        'slug' => 'soundbar-boxe-portabile',
                        'hint_ro' => 'sisteme Home Theatre, soundbar-uri și boxe portabile Bluetooth cu sunet puternic',
                        'hint_ru' => 'домашние кинотеатры, саундбары и портативные Bluetooth-колонки с мощным звуком',
                    ],
                    [
                        'name' => 'Foto, Video & Drone',
                        'name_ru' => 'Фото, видео и дроны',
                        'slug' => 'foto-video-drone',
                        'hint_ro' => 'camere mirrorless, obiective, camere de acțiune GoPro, drone DJI, stabilizatoare și trepiede',
                        'hint_ru' => 'беззеркальные камеры, объективы, экшн-камеры GoPro, дроны DJI, стабилизаторы и штативы',
                    ],
                ],
            ],
        ];
    }
}
