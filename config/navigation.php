<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Nxtperson Private Limited - Navigation Architecture
    |--------------------------------------------------------------------------
    | Official Client-Mandated 8-Item Top-Level Navigation Hierarchy:
    | 1. Home (Direct Link)
    | 2. About Us (Direct Link)
    | 3. Industry Service (Mega Menu - Agriculture, IT & Technology, Food Packaging)
    | 4. Products (Mega Menu - IT Products, Food Packaging Products, Agri Inputs)
    | 5. Partner / Network (Mega Menu - Partners, Investors, Register Business, Centres)
    | 6. Media (Direct Link)
    | 7. Career (Direct Link)
    | 8. Contact Us (Direct Link)
    */

    'items' => [
        [
            'id' => 'home',
            'type' => 'link',
            'label_key' => 'messages.nav.home',
            'default_label' => 'Home',
            'route' => 'home',
            'icon' => 'home',
        ],
        [
            'id' => 'about-us',
            'type' => 'link',
            'label_key' => 'messages.nav.about_us',
            'default_label' => 'About Us',
            'route' => 'about',
            'icon' => 'info',
        ],
        [
            'id' => 'industry-service',
            'type' => 'mega',
            'label_key' => 'messages.nav.industry_service',
            'default_label' => 'Industry Service',
            'badge' => '3 Verticals',
            'icon' => 'briefcase',
            'columns' => [
                [
                    'title_key' => 'messages.nav.agriculture',
                    'default_title' => 'Agriculture',
                    'icon' => 'leaf',
                    'links' => [
                        [
                            'default_label' => 'Farmer Services',
                            'route' => 'services.agriculture.farmer',
                            'desc' => 'Soil testing, farm tagging, weather alerts, advisory & 9 farmer tools',
                            'icon' => 'smartphone',
                            'badge' => 'Farmer App',
                        ],
                        [
                            'default_label' => 'Agripreneur Services',
                            'route' => 'services.agriculture.agripreneur',
                            'desc' => 'FPOs, APMCs, sourcing, assaying, AI grading & B2B linkages',
                            'icon' => 'users',
                            'badge' => 'Agripreneurs',
                        ],
                        [
                            'default_label' => 'Institutional Buyer Business Services',
                            'route' => 'services.agriculture.institutional-buyers',
                            'desc' => 'Complete procurement control, POs, GRN, inventory & shipment tracking',
                            'icon' => 'truck',
                            'badge' => 'Procurement',
                        ],
                        [
                            'default_label' => 'Know Your Soil',
                            'route' => 'soil.index',
                            'desc' => 'Scientific soil testing, NPK & pH diagnostic reports',
                            'icon' => 'microscope',
                        ],
                        [
                            'default_label' => 'Mandi Rates & Market Linkages',
                            'route' => 'mandi.index',
                            'desc' => 'Live APMC market yard rates across Gujarat and India',
                            'icon' => 'trending-up',
                        ],
                    ],
                ],
                [
                    'title_key' => 'messages.nav.it_technology',
                    'default_title' => 'IT & Technology Service',
                    'icon' => 'code',
                    'links' => [
                        [
                            'default_label' => 'IT Consulting & Digital Transformation',
                            'route' => 'services.it-technology',
                            'fragment' => 'consulting',
                            'desc' => 'Enterprise digitization, process automation & tech strategy',
                            'icon' => 'lightbulb',
                        ],
                        [
                            'default_label' => 'Website & E-Commerce Development',
                            'route' => 'services.it-technology',
                            'fragment' => 'ecommerce',
                            'desc' => 'Responsive web applications, portals & digital commerce',
                            'icon' => 'globe',
                        ],
                        [
                            'default_label' => 'Customised ERP & Software Development',
                            'route' => 'services.it-technology',
                            'fragment' => 'erp',
                            'desc' => 'Tailored enterprise ERP, supply chain & workflow solutions',
                            'icon' => 'server',
                        ],
                        [
                            'default_label' => 'Cloud Hosting Services',
                            'route' => 'services.it-technology',
                            'fragment' => 'cloud',
                            'desc' => 'Cloud deployment, scalability, monitoring & 99.9% uptime',
                            'icon' => 'cloud',
                        ],
                        [
                            'default_label' => 'Logo, Brochure & Corporate Design',
                            'route' => 'services.it-technology',
                            'fragment' => 'design',
                            'desc' => 'Brand identity, company profiles, brochures & annual reports',
                            'icon' => 'palette',
                        ],
                        [
                            'default_label' => 'Hardware Integration & Repair Services',
                            'route' => 'services.it-technology',
                            'fragment' => 'hardware',
                            'desc' => 'IoT, smart sensors, CCTV, laptop & equipment diagnostics',
                            'icon' => 'cpu',
                        ],
                    ],
                ],
                [
                    'title_key' => 'messages.nav.food_packaging',
                    'default_title' => 'Food Packaging & Disposable',
                    'icon' => 'package',
                    'links' => [
                        [
                            'default_label' => 'Eco-Friendly Bagasse Tableware',
                            'route' => 'services.food-packaging',
                            'fragment' => 'bagasse',
                            'desc' => '100% biodegradable sugarcane pulp bowls, plates & meal trays',
                            'icon' => 'leaf',
                            'badge' => 'Eco-Friendly',
                        ],
                        [
                            'default_label' => 'Paper Food Packaging Solutions',
                            'route' => 'services.food-packaging',
                            'fragment' => 'paper',
                            'desc' => 'Food-grade cups, leak-proof bowls, wrap paper & napkins',
                            'icon' => 'file-text',
                        ],
                        [
                            'default_label' => 'Aluminium Foil Containers & Rolls',
                            'route' => 'services.food-packaging',
                            'fragment' => 'aluminium',
                            'desc' => 'Heavy-duty foil containers, commercial rolls & silver plates',
                            'icon' => 'box',
                        ],
                        [
                            'default_label' => 'Commercial Disposable Products',
                            'route' => 'services.food-packaging',
                            'fragment' => 'plastic',
                            'desc' => 'Hinged containers, cups, microwavable boxes & cling film',
                            'icon' => 'archive',
                        ],
                        [
                            'default_label' => 'Overview of Packaging Vertical',
                            'route' => 'services.food-packaging',
                            'desc' => 'Sustainable packaging solutions for QSRs, caterers & retail',
                            'icon' => 'layers',
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'products',
            'type' => 'mega',
            'label_key' => 'messages.nav.products',
            'default_label' => 'Products',
            'badge' => 'Catalogue',
            'icon' => 'shopping-bag',
            'columns' => [
                [
                    'default_title' => 'IT Products',
                    'icon' => 'cpu',
                    'links' => [
                        [
                            'default_label' => 'CCTV Surveillance Systems',
                            'route' => 'products.it',
                            'fragment' => 'cctv',
                            'desc' => 'High-definition IP cameras, NVR storage & AI perimeter detection',
                            'icon' => 'camera',
                        ],
                        [
                            'default_label' => 'Enterprise POS Solutions',
                            'route' => 'products.it',
                            'fragment' => 'pos',
                            'desc' => 'Touch billing terminals, barcode scanners & receipt printers',
                            'icon' => 'credit-card',
                        ],
                        [
                            'default_label' => 'Firewall & Network Security',
                            'route' => 'products.it',
                            'fragment' => 'firewall',
                            'desc' => 'UTM firewalls, secure VPN gateways & DDoS mitigation',
                            'icon' => 'shield-check',
                        ],
                        [
                            'default_label' => 'Commercial LED Screen & Displays',
                            'route' => 'products.it',
                            'fragment' => 'led',
                            'desc' => 'Indoor/outdoor LED video walls, digital signage & kiosks',
                            'icon' => 'monitor',
                        ],
                        [
                            'default_label' => 'View All IT Products',
                            'route' => 'products.it',
                            'desc' => 'Complete enterprise hardware & automation systems catalog',
                            'icon' => 'arrow-right',
                            'badge' => 'Hardware',
                        ],
                    ],
                ],
                [
                    'default_title' => 'Food Packaging & Disposables',
                    'icon' => 'package',
                    'links' => [
                        [
                            'default_label' => 'Bagasse Products (Bowls, Plates, Trays)',
                            'route' => 'products.food-packaging',
                            'fragment' => 'bagasse',
                            'desc' => '180ml-500ml bowls, 7"-12" plates, multi-compartment trays',
                            'icon' => 'leaf',
                        ],
                        [
                            'default_label' => 'Paper Products (Cups, Wrap, Bowls)',
                            'route' => 'products.food-packaging',
                            'fragment' => 'paper',
                            'desc' => 'Hot/cold cups, greaseproof wrapping paper, bowls & tissues',
                            'icon' => 'file-text',
                        ],
                        [
                            'default_label' => 'Aluminium Foil (Containers & Rolls)',
                            'route' => 'products.food-packaging',
                            'fragment' => 'aluminium',
                            'desc' => '250ml-1000ml foil containers with lids, commercial foil rolls',
                            'icon' => 'box',
                        ],
                        [
                            'default_label' => 'Plastic Products (Hinged Boxes, Film)',
                            'route' => 'products.food-packaging',
                            'fragment' => 'plastic',
                            'desc' => 'Microwavable boxes, clear cups, cutlery & food-grade cling film',
                            'icon' => 'archive',
                        ],
                        [
                            'default_label' => 'View Packaging Catalogue',
                            'route' => 'products.food-packaging',
                            'desc' => 'Explore all biodegradable & commercial disposable supplies',
                            'icon' => 'arrow-right',
                            'badge' => 'Commercial',
                        ],
                    ],
                ],
                [
                    'default_title' => 'Agricultural Inputs & Master Directory',
                    'icon' => 'store',
                    'links' => [
                        [
                            'default_label' => 'Master Products Catalogue',
                            'route' => 'products.catalogue',
                            'desc' => 'Combined cross-industry directory across all business verticals',
                            'icon' => 'layers',
                            'badge' => 'Master',
                        ],
                        [
                            'default_label' => 'Certified Agricultural Inputs',
                            'route' => 'products.index',
                            'desc' => 'Certified seeds, organic fertilizers & bio-pesticides catalog',
                            'icon' => 'check-circle',
                            'badge' => 'Live Store',
                        ],
                        [
                            'default_label' => 'Verified Input Manufacturers',
                            'route' => 'manufacturers.index',
                            'desc' => 'Direct directory of certified seed & fertilizer manufacturers',
                            'icon' => 'building',
                        ],
                        [
                            'default_label' => 'Local Agro Stores & Distributors',
                            'route' => 'distributors.index',
                            'desc' => 'Locate authorized agro dealers and distributors by pincode',
                            'icon' => 'map-pin',
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'partner-network',
            'type' => 'mega',
            'label_key' => 'messages.nav.partner_network',
            'default_label' => 'Partner / Network',
            'icon' => 'users',
            'columns' => [
                [
                    'default_title' => 'Partner Ecosystem',
                    'icon' => 'briefcase',
                    'links' => [
                        [
                            'default_label' => 'Our Partners',
                            'route' => 'partner-network.partners',
                            'desc' => 'Collaborating with iHub, AIC, Adani, IFFCO, GSFC & industry leaders',
                            'icon' => 'shield-check',
                            'badge' => 'Ecosystem',
                        ],
                        [
                            'default_label' => 'Stakeholder Ecosystem',
                            'route' => 'ecosystem.index',
                            'desc' => 'Integrated relationship model connecting 10 agriculture participants',
                            'icon' => 'users',
                        ],
                    ],
                ],
                [
                    'default_title' => 'Institutional & Expansion Network',
                    'icon' => 'trending-up',
                    'links' => [
                        [
                            'default_label' => 'Investors',
                            'route' => 'partner-network.investors',
                            'desc' => 'Strategic growth vision, market reach & investment opportunities',
                            'icon' => 'chart-line',
                        ],
                        [
                            'default_label' => 'Register Business',
                            'route' => 'partner-network.register',
                            'desc' => 'Join Nxtperson as an institutional buyer, supplier, FPO or partner',
                            'icon' => 'user-plus',
                            'badge' => 'Onboarding',
                        ],
                        [
                            'default_label' => 'Distribution Centres',
                            'route' => 'partner-network.centres',
                            'desc' => 'Verified regional aggregation hubs, cold storage & APMC centers',
                            'icon' => 'map-pin',
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'media',
            'type' => 'link',
            'label_key' => 'messages.nav.media',
            'default_label' => 'Media',
            'route' => 'media.index',
            'icon' => 'film',
        ],
        [
            'id' => 'career',
            'type' => 'link',
            'label_key' => 'messages.nav.career',
            'default_label' => 'Career',
            'route' => 'careers.index',
            'icon' => 'briefcase',
        ],
        [
            'id' => 'contact-us',
            'type' => 'link',
            'label_key' => 'messages.nav.contact_us',
            'default_label' => 'Contact Us',
            'route' => 'contact.index',
            'icon' => 'phone',
        ],
    ],
];
