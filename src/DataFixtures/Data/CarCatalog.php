<?php

namespace App\DataFixtures\Data;

use App\Enum\Fuel;
use App\Enum\Transmission;

/**
 * Catalogue de modèles réels (marché français) utilisé par les fixtures.
 *
 * - years      : années de commercialisation de la génération (début, fin) ;
 *                une version peut avoir ses propres 'years' (lancée plus tard)
 * - slug       : dossier des photos dans public/uploads/cars/<slug>/
 * - engineSize : cylindrée en cm³ (0 pour l'électrique)
 * - power      : puissance en ch
 * - newPrice   : prix catalogue neuf approximatif en €
 */
final class CarCatalog
{
    public const MODELS = [
        [
            'brand' => 'Peugeot', 'model' => '208', 'slug' => 'peugeot-208', 'years' => [2019, 2026],
            'versions' => [
                ['name' => '1.2 PureTech 75', 'engineSize' => 1199, 'power' => 75, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 18500],
                ['name' => '1.2 PureTech 100', 'engineSize' => 1199, 'power' => 100, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 21500],
                ['name' => '1.2 PureTech 100 EAT8', 'engineSize' => 1199, 'power' => 100, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 23500],
                ['name' => '1.5 BlueHDi 100', 'engineSize' => 1499, 'power' => 100, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Manuelle, 'newPrice' => 23000],
                ['name' => 'e-208 136', 'years' => [2020, 2026], 'engineSize' => 0, 'power' => 136, 'fuel' => Fuel::Electrique, 'transmission' => Transmission::Automatique, 'newPrice' => 33000],
            ],
        ],
        [
            'brand' => 'Peugeot', 'model' => '3008', 'slug' => 'peugeot-3008', 'years' => [2016, 2023],
            'versions' => [
                ['name' => '1.2 PureTech 130', 'engineSize' => 1199, 'power' => 130, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 32000],
                ['name' => '1.2 PureTech 130 EAT8', 'engineSize' => 1199, 'power' => 130, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 34000],
                ['name' => '1.5 BlueHDi 130 EAT8', 'engineSize' => 1499, 'power' => 130, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Automatique, 'newPrice' => 36500],
                ['name' => 'Hybrid 225 e-EAT8', 'years' => [2020, 2023], 'engineSize' => 1598, 'power' => 225, 'fuel' => Fuel::HybrideRechargeable, 'transmission' => Transmission::Automatique, 'newPrice' => 45000],
            ],
        ],
        [
            'brand' => 'Renault', 'model' => 'Clio', 'slug' => 'renault-clio', 'years' => [2019, 2026],
            'versions' => [
                ['name' => 'TCe 90', 'engineSize' => 999, 'power' => 90, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 19500],
                ['name' => 'Blue dCi 100', 'engineSize' => 1461, 'power' => 100, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Manuelle, 'newPrice' => 22500],
                ['name' => 'E-Tech Hybride 140', 'years' => [2020, 2026], 'engineSize' => 1598, 'power' => 140, 'fuel' => Fuel::Hybride, 'transmission' => Transmission::Automatique, 'newPrice' => 25500],
            ],
        ],
        [
            'brand' => 'Renault', 'model' => 'Captur', 'slug' => 'renault-captur', 'years' => [2019, 2026],
            'versions' => [
                ['name' => 'TCe 90', 'engineSize' => 999, 'power' => 90, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 23500],
                ['name' => 'TCe 140 EDC', 'engineSize' => 1333, 'power' => 140, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 28000],
                ['name' => 'E-Tech Plug-in 160', 'years' => [2020, 2026], 'engineSize' => 1598, 'power' => 160, 'fuel' => Fuel::HybrideRechargeable, 'transmission' => Transmission::Automatique, 'newPrice' => 35000],
            ],
        ],
        [
            'brand' => 'Citroën', 'model' => 'C3', 'slug' => 'citroen-c3', 'years' => [2016, 2023],
            'versions' => [
                ['name' => '1.2 PureTech 83', 'engineSize' => 1199, 'power' => 83, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 17500],
                ['name' => '1.2 PureTech 110 EAT6', 'engineSize' => 1199, 'power' => 110, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 21500],
                ['name' => '1.5 BlueHDi 100', 'engineSize' => 1499, 'power' => 100, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Manuelle, 'newPrice' => 20500],
            ],
        ],
        [
            'brand' => 'Volkswagen', 'model' => 'Golf', 'slug' => 'volkswagen-golf', 'years' => [2020, 2026],
            'versions' => [
                ['name' => '1.5 TSI 130', 'engineSize' => 1498, 'power' => 130, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 30000],
                ['name' => '2.0 TDI 150 DSG7', 'engineSize' => 1968, 'power' => 150, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Automatique, 'newPrice' => 36000],
                ['name' => 'GTI 245 DSG7', 'engineSize' => 1984, 'power' => 245, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 45000],
            ],
        ],
        [
            'brand' => 'Volkswagen', 'model' => 'Polo', 'slug' => 'volkswagen-polo', 'years' => [2017, 2026],
            'versions' => [
                ['name' => '1.0 MPI 80', 'engineSize' => 999, 'power' => 80, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 18500],
                ['name' => '1.0 TSI 95', 'engineSize' => 999, 'power' => 95, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 21000],
                ['name' => '1.0 TSI 110 DSG7', 'engineSize' => 999, 'power' => 110, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 24500],
            ],
        ],
        [
            'brand' => 'Toyota', 'model' => 'Yaris', 'slug' => 'toyota-yaris', 'years' => [2020, 2026],
            'versions' => [
                ['name' => '1.0 VVT-i 72', 'engineSize' => 998, 'power' => 72, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 18500],
                ['name' => '1.5 Hybride 116', 'engineSize' => 1490, 'power' => 116, 'fuel' => Fuel::Hybride, 'transmission' => Transmission::Automatique, 'newPrice' => 24000],
            ],
        ],
        [
            'brand' => 'Toyota', 'model' => 'C-HR', 'slug' => 'toyota-chr', 'years' => [2016, 2023],
            'versions' => [
                ['name' => '1.8 Hybride 122', 'engineSize' => 1798, 'power' => 122, 'fuel' => Fuel::Hybride, 'transmission' => Transmission::Automatique, 'newPrice' => 31000],
                ['name' => '2.0 Hybride 184', 'years' => [2019, 2023], 'engineSize' => 1987, 'power' => 184, 'fuel' => Fuel::Hybride, 'transmission' => Transmission::Automatique, 'newPrice' => 36000],
            ],
        ],
        [
            'brand' => 'BMW', 'model' => 'Série 1', 'slug' => 'bmw-serie-1', 'years' => [2019, 2024],
            'versions' => [
                ['name' => '118i 140 DKG7', 'engineSize' => 1499, 'power' => 140, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 34000],
                ['name' => '118d 150 BVA8', 'engineSize' => 1995, 'power' => 150, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Automatique, 'newPrice' => 37000],
                ['name' => 'M135i xDrive 306', 'engineSize' => 1998, 'power' => 306, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 54000],
            ],
        ],
        [
            'brand' => 'BMW', 'model' => 'Série 3', 'slug' => 'bmw-serie-3', 'years' => [2019, 2026],
            'versions' => [
                ['name' => '320d 190 BVA8', 'engineSize' => 1995, 'power' => 190, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Automatique, 'newPrice' => 48000],
                ['name' => '330e 292 BVA8', 'engineSize' => 1998, 'power' => 292, 'fuel' => Fuel::HybrideRechargeable, 'transmission' => Transmission::Automatique, 'newPrice' => 55000],
            ],
        ],
        [
            'brand' => 'Audi', 'model' => 'A3 Sportback', 'slug' => 'audi-a3', 'years' => [2020, 2026],
            'versions' => [
                ['name' => '30 TDI 116', 'engineSize' => 1968, 'power' => 116, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Manuelle, 'newPrice' => 33000],
                ['name' => '35 TFSI 150 S tronic', 'engineSize' => 1498, 'power' => 150, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 37000],
                ['name' => '40 TFSIe 204 S tronic', 'engineSize' => 1395, 'power' => 204, 'fuel' => Fuel::HybrideRechargeable, 'transmission' => Transmission::Automatique, 'newPrice' => 44000],
            ],
        ],
        [
            'brand' => 'Tesla', 'model' => 'Model 3', 'slug' => 'tesla-model-3', 'years' => [2019, 2026],
            'versions' => [
                ['name' => 'Propulsion', 'engineSize' => 0, 'power' => 283, 'fuel' => Fuel::Electrique, 'transmission' => Transmission::Automatique, 'newPrice' => 45000],
                ['name' => 'Grande Autonomie AWD', 'engineSize' => 0, 'power' => 498, 'fuel' => Fuel::Electrique, 'transmission' => Transmission::Automatique, 'newPrice' => 52000],
            ],
        ],
        [
            'brand' => 'Dacia', 'model' => 'Sandero', 'slug' => 'dacia-sandero', 'years' => [2020, 2026],
            'versions' => [
                ['name' => 'TCe 90', 'engineSize' => 999, 'power' => 90, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 14500],
                ['name' => 'ECO-G 100', 'engineSize' => 999, 'power' => 100, 'fuel' => Fuel::Gpl, 'transmission' => Transmission::Manuelle, 'newPrice' => 15500],
            ],
        ],
        [
            'brand' => 'Dacia', 'model' => 'Duster', 'slug' => 'dacia-duster', 'years' => [2018, 2023],
            'versions' => [
                ['name' => 'Blue dCi 115', 'engineSize' => 1461, 'power' => 115, 'fuel' => Fuel::Diesel, 'transmission' => Transmission::Manuelle, 'newPrice' => 21500],
                ['name' => 'TCe 150 EDC', 'engineSize' => 1333, 'power' => 150, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Automatique, 'newPrice' => 23500],
                ['name' => 'ECO-G 100', 'years' => [2022, 2023], 'engineSize' => 999, 'power' => 100, 'fuel' => Fuel::Gpl, 'transmission' => Transmission::Manuelle, 'newPrice' => 19500],
            ],
        ],
        [
            'brand' => 'Fiat', 'model' => '500', 'slug' => 'fiat-500', 'years' => [2015, 2023],
            'versions' => [
                ['name' => '1.2 69', 'engineSize' => 1242, 'power' => 69, 'fuel' => Fuel::Essence, 'transmission' => Transmission::Manuelle, 'newPrice' => 15000],
                ['name' => '1.0 Hybrid 70', 'years' => [2020, 2023], 'engineSize' => 999, 'power' => 70, 'fuel' => Fuel::Hybride, 'transmission' => Transmission::Manuelle, 'newPrice' => 16500],
            ],
        ],
    ];

    public const OPTIONS_BASE = [
        'Climatisation',
        'Régulateur de vitesse',
        'Bluetooth',
        'Radar de recul',
        'Apple CarPlay / Android Auto',
        'Jantes alliage',
        'Vitres arrière surteintées',
        'Allumage automatique des feux',
        'Capteur de pluie',
        'Écran tactile',
        'Aide au maintien dans la voie',
        'Freinage d\'urgence automatique',
    ];

    public const OPTIONS_PREMIUM = [
        'Climatisation automatique bi-zone',
        'GPS',
        'Caméra de recul',
        'Sièges chauffants',
        'Régulateur adaptatif',
        'Toit ouvrant panoramique',
        'Phares LED',
        'Hayon électrique',
        'Sellerie cuir',
        'Accès et démarrage sans clé',
        'Combiné d\'instruments numérique',
        'Recharge sans fil smartphone',
        'Système audio premium',
        'Affichage tête haute',
    ];
}
