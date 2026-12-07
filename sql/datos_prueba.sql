-- =====================================================================
--  SportMaster - Script SQL de datos de prueba
--  Compatible con sportmaster_db (MariaDB / MySQL - XAMPP)
--  Incluye:
--    * 12 cuentas (2 Administradores, 5 Empleados, 5 Usuarios)
--    * 120 productos (20 por cada una de las 6 categorías)
-- =====================================================================

USE sportmaster_db;

-- Asegurar columna categoria en productos si aún no se ha aplicado
ALTER TABLE productos
    ADD COLUMN IF NOT EXISTS categoria VARCHAR(60) NOT NULL DEFAULT 'Deportes y Fitness' AFTER nombre_producto;

-- =====================================================================
-- 1. CUENTAS DE ACCESO Y PERSONAL (12 registros)
--    Nota: auth.php / index.php comparan `clave` en texto plano.
--    Todas las claves cumplen: >=8 caracteres, 1 mayús, 1 minús, 1 número, 1 especial.
-- =====================================================================
INSERT INTO usuarios_sistema
    (usuario, alias, clave, telefono, correo, sexo, rol, intentos_fallidos, estado_cuenta)
VALUES
    -- 2 Administradores
    ('admin1',      'Carlos Mendoza',   'Admin#2026',    '5510001001', 'carlos.mendoza@sportmaster.mx',   'Masculino', 'Administrador', 0, 'Activo'),
    ('admin2',      'Laura Navarro',    'Laura@2026',    '5510001002', 'laura.navarro@sportmaster.mx',    'Femenino',  'Administrador', 0, 'Activo'),

    -- 5 Empleados
    ('emp_diego',   'Diego Ramírez',    'Diego#2026',    '5520002001', 'diego.ramirez@sportmaster.mx',    'Masculino', 'Empleado',      0, 'Activo'),
    ('emp_sofia',   'Sofía Herrera',    'Sofia$2026',    '5520002002', 'sofia.herrera@sportmaster.mx',    'Femenino',  'Empleado',      0, 'Activo'),
    ('emp_mateo',   'Mateo Torres',     'Mateo!2026',    '5520002003', 'mateo.torres@sportmaster.mx',     'Masculino', 'Empleado',      0, 'Activo'),
    ('emp_valeria', 'Valeria Cruz',     'Vale*2026',     '5520002004', 'valeria.cruz@sportmaster.mx',     'Femenino',  'Empleado',      0, 'Activo'),
    ('emp_javier',  'Javier Morales',   'Javi%2026',     '5520002005', 'javier.morales@sportmaster.mx',   'Masculino', 'Empleado',      0, 'Activo'),

    -- 5 Usuarios (Clientes)
    ('usr_andrea',  'Andrea Flores',    'Andre#2026',    '5530003001', 'andrea.flores@correo.com',        'Femenino',  'Usuario',       0, 'Activo'),
    ('usr_luis',    'Luis Castillo',    'Luis@2026',     '5530003002', 'luis.castillo@correo.com',        'Masculino', 'Usuario',       0, 'Activo'),
    ('usr_camila',  'Camila Vargas',    'Cami$2026',     '5530003003', 'camila.vargas@correo.com',        'Femenino',  'Usuario',       0, 'Activo'),
    ('usr_pablo',   'Pablo Ortega',     'Pablo!2026',    '5530003004', 'pablo.ortega@correo.com',         'Masculino', 'Usuario',       0, 'Activo'),
    ('usr_elena',   'Elena Ríos',       'Elena*2026',    '5530003005', 'elena.rios@correo.com',           'Femenino',  'Usuario',       0, 'Activo')
ON DUPLICATE KEY UPDATE
    alias = VALUES(alias),
    clave = VALUES(clave),
    telefono = VALUES(telefono),
    correo = VALUES(correo),
    sexo = VALUES(sexo),
    rol = VALUES(rol),
    estado_cuenta = VALUES(estado_cuenta);

-- =====================================================================
-- 2. PRODUCTOS (120 registros: 20 por cada categoría)
-- =====================================================================
INSERT INTO productos
    (cod_barras, nombre_producto, categoria, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta)
VALUES
    -- -----------------------------------------------------------------
    -- Categoría 1: Deportes y Fitness (20 registros)
    -- -----------------------------------------------------------------
    ('750100100001', 'Balón de Fútbol Pro Match #5',        'Deportes y Fitness', 25, 'Nike Sports',       'Cuero sintético texturizado, talla 5 oficial FIFA',                 NULL, 420.00,  699.00),
    ('750100100002', 'Balón de Básquetbol Indoor/Outdoor',  'Deportes y Fitness', 18, 'Spalding MX',       'Caucho composite de alto agarre, talla 7 oficial',                  NULL, 380.00,  629.00),
    ('750100100003', 'Balón de Voleibol Soft Touch',        'Deportes y Fitness', 22, 'Mikasa México',     'Cubierta suave acolchada para cancha o playa',                      NULL, 310.00,  529.00),
    ('750100100004', 'Mancuerna Hexagonal 10 kg (Pieza)',   'Deportes y Fitness', 16, 'FitForce Pro',      'Núcleo de hierro recubierto en caucho anti-impacto',                NULL, 450.00,  749.00),
    ('750100100005', 'Mancuerna Hexagonal 5 kg (Par)',      'Deportes y Fitness', 20, 'FitForce Pro',      'Par de mancuernas ergonómicas recubiertas en hule',                 NULL, 410.00,  689.00),
    ('750100100006', 'Pesa Rusa Kettlebell 12 kg',          'Deportes y Fitness', 14, 'IronCore',          'Hierro fundido con base plana y recubrimiento mate',                NULL, 520.00,  849.00),
    ('750100100007', 'Tapete de Yoga Antiderrapante 6mm',   'Deportes y Fitness', 35, 'ZenSport',          'Espuma TPE ecológica de 183 x 61 cm con correa',                    NULL, 190.00,  349.00),
    ('750100100008', 'Set 5 Ligas de Resistencia Tela',     'Deportes y Fitness', 40, 'FitForce Pro',      '5 niveles de tensión con bolsa de transporte',                      NULL, 165.00,  299.00),
    ('750100100009', 'Cuerda para Saltar Speed Rodamientos','Deportes y Fitness', 45, 'CrossPro',          'Cable de acero recubierto en PVC, longitud ajustable',              NULL, 110.00,  219.00),
    ('750100100010', 'Rueda Abdominal Doble Estabilidad',   'Deportes y Fitness', 28, 'CrossPro',          'Incluye tapete pequeño para rodillas y mangos acolchados',          NULL, 150.00,  279.00),
    ('750100100011', 'Raqueta de Tenis Grafito 27"',        'Deportes y Fitness', 10, 'Wilson Sports',     'Marco ligero de grafito, grip 4 3/8 encordada',                     NULL, 1350.00, 2190.00),
    ('750100100012', 'Tubo de 3 Pelotas de Tenis Presión',  'Deportes y Fitness', 50, 'Wilson Sports',     'Fieltro de alta durabilidad para todo tipo de cancha',              NULL, 95.00,   179.00),
    ('750100100013', 'Pala de Pádel Fibra de Carbono',      'Deportes y Fitness', 9,  'Babolat MX',        'Núcleo EVA Soft, forma lágrima para control y potencia',            NULL, 1850.00, 2890.00),
    ('750100100014', 'Rodillo de Espuma Foam Roller 45cm',  'Deportes y Fitness', 24, 'ZenSport',          'Alta densidad para descarga muscular y recuperación',                 NULL, 180.00,  329.00),
    ('750100100015', 'Banco Ajustable Multiposición',       'Deportes y Fitness', 6,  'IronCore',          'Respaldo con 6 ángulos de inclinación, soporta 250 kg',             NULL, 2100.00, 3290.00),
    ('750100100016', 'Balón Medicinal 6 kg Texturizado',    'Deportes y Fitness', 12, 'CrossPro',          'Superficie antideslizante ideal para core y funcional',              NULL, 390.00,  649.00),
    ('750100100017', 'Escalera de Agilidad 6 Metros',       'Deportes y Fitness', 20, 'Adidas Training',   '12 peldaños planos ajustables para entrenamiento de velocidad',     NULL, 210.00,  379.00),
    ('750100100018', 'Set 10 Conos de Entrenamiento',       'Deportes y Fitness', 32, 'Adidas Training',   'Plástico flexible alta visibilidad colores neón',                    NULL, 120.00,  229.00),
    ('750100100019', 'Barra Z Olímpica 120 cm Cromada',     'Deportes y Fitness', 8,  'IronCore',          'Acero cromado con agarre moleteado y seguros incluidos',             NULL, 890.00,  1450.00),
    ('750100100020', 'Saco de Boxeo Relleno 1.20 m',        'Deportes y Fitness', 5,  'Everlast MX',       'Lona reforzada con cadenas metálicas y destorcedor',                NULL, 1450.00, 2390.00),

    -- -----------------------------------------------------------------
    -- Categoría 2: Moda (20 registros)
    -- -----------------------------------------------------------------
    ('750100200001', 'Playera Dry-Fit Running Negra M',     'Moda', 30, 'Nike Apparel',      'Tela transpirable de secado rápido, corte atlético',                NULL, 260.00,  499.00),
    ('750100200002', 'Playera Dry-Fit Running Azul L',      'Moda', 26, 'Nike Apparel',      'Tecnología de ventilación en espalda, costura plana',               NULL, 260.00,  499.00),
    ('750100200003', 'Short Deportivo 2 en 1 Compresión M', 'Moda', 24, 'Under Armour MX',   'Malla interna de compresión y bolsillo lateral para teléfono',      NULL, 340.00,  649.00),
    ('750100200004', 'Short Fútbol Clásico Blanco L',       'Moda', 28, 'Adidas Originals',  'Poliéster ligero con cintura elástica y cordón',                    NULL, 230.00,  449.00),
    ('750100200005', 'Sudadera Hoodie Entrenamiento Gris M','Moda', 15, 'Puma Sport',        'Felpa suave con capucha ajustable y bolsa canguro',                 NULL, 580.00,  999.00),
    ('750100200006', 'Pants Jogger Slim Fit Negro L',       'Moda', 20, 'Puma Sport',        'Algodón-poliéster elástico con cierres en bolsillos',               NULL, 490.00,  879.00),
    ('750100200007', 'Leggings Deportivos Cintura Alta S',  'Moda', 22, 'Reebok Fit',        'Tela opaca elástica en 4 direcciones para gym y yoga',              NULL, 420.00,  769.00),
    ('750100200008', 'Top Deportivo Alto Impacto M',        'Moda', 25, 'Reebok Fit',        'Soporte firme con espalda cruzada y copas removibles',              NULL, 290.00,  549.00),
    ('750100200009', 'Chamarra Rompevientos Impermeable M', 'Moda', 14, 'Columbia Sport',    'Repelente al agua con reflejantes y capucha plegable',              NULL, 760.00,  1290.00),
    ('750100200010', 'Jersey Selección Local Edición Fan L','Moda', 18, 'Adidas Originals',  'Tejido ligero respirable, escudo bordado',                          NULL, 690.00,  1199.00),
    ('750100200011', 'Camiseta Sin Mangas Gym Tank XL',     'Moda', 27, 'Under Armour MX',   'Corte amplio en sisa, control de humedad y antiolor',               NULL, 220.00,  419.00),
    ('750100200012', 'Conjunto Tracksuit Completo Azul M',  'Moda', 11, 'Adidas Originals',  'Chamarra con cierre completo y pantalón a juego',                   NULL, 920.00,  1590.00),
    ('750100200013', 'Licra Térmica Manga Larga Negra M',   'Moda', 19, 'Under Armour MX',   'Primera capa térmica de compresión para clima frío',                NULL, 350.00,  629.00),
    ('750100200014', 'Falda-Short Tenis Blanca S',          'Moda', 16, 'Wilson Apparel',    'Con short interior y bolsillo para pelota de tenis',                NULL, 360.00,  649.00),
    ('750100200015', 'Polo Golf Transpirable Marino L',     'Moda', 17, 'Nike Apparel',      'Cuello tejido, protección UV 40+ y tela piqué técnica',             NULL, 440.00,  799.00),
    ('750100200016', 'Gorra Running Ultraligera Ajustable', 'Moda', 34, 'Nike Apparel',      'Paneles microperforados con banda absorbente de sudor',             NULL, 195.00,  379.00),
    ('750100200017', 'Calcetas Compresión Media Caña (3pz)', 'Moda', 42, 'Puma Sport',       'Arco reforzado y amortiguación en talón y punta',                   NULL, 145.00,  279.00),
    ('750100200018', 'Traje de Natación Deportivo Entero M','Moda', 13, 'Speedo MX',         'Tela resistente al cloro con secado ultra rápido',                  NULL, 480.00,  849.00),
    ('750100200019', 'Short de Natación Secado Rápido L',   'Moda', 21, 'Speedo MX',         'Forro interno en malla e hidrofóbico para alberca o playa',         NULL, 310.00,  579.00),
    ('750100200020', 'Chaleco Running Reflejante Ligero',   'Moda', 15, 'Columbia Sport',    'Bolsillo frontal con cierre y cintas reflejantes 360°',             NULL, 390.00,  699.00),

    -- -----------------------------------------------------------------
    -- Categoría 3: Calzado (20 registros)
    -- -----------------------------------------------------------------
    ('750100300001', 'Tenis Running Air Pulse 27 MX',       'Calzado', 12, 'Nike Footwear',    'Amortiguación reactiva de espuma, malla respirable',                NULL, 1250.00, 2190.00),
    ('750100300002', 'Tenis Running Air Pulse 26 MX',       'Calzado', 10, 'Nike Footwear',    'Amortiguación reactiva para asfalto, peso 245 g',                   NULL, 1250.00, 2190.00),
    ('750100300003', 'Tenis Trail Montaña Grip 27.5 MX',    'Calzado', 8,  'Salomon MX',       'Suela taqueada todo terreno con puntera reforzada',                 NULL, 1550.00, 2590.00),
    ('750100300004', 'Tachones Fútbol Pasto Natural 27 MX', 'Calzado', 14, 'Adidas Footwear',  'Tacos FG moldeados, empeine texturizado para mayor control',        NULL, 1180.00, 1990.00),
    ('750100300005', 'Multitacos Fútbol Rápido Turf 26.5 MX','Calzado', 16, 'Puma Footwear',   'Suela TF para pasto sintético y cemento',                           NULL, 890.00,  1490.00),
    ('750100300006', 'Tenis Básquetbol High Court 28 MX',   'Calzado', 9,  'Nike Footwear',    'Tobillera alta acolchada y suela multidireccional',                 NULL, 1480.00, 2490.00),
    ('750100300007', 'Tenis Training CrossFit Flex 25.5 MX','Calzado', 13, 'Reebok Footwear',  'Talón plano estable para levantamiento de pesas',                   NULL, 1120.00, 1890.00),
    ('750100300008', 'Tenis Urbano Deportivo Classic 24 MX','Calzado', 18, 'Adidas Footwear',  'Plantilla acolchada EVA y corte sintético fácil de limpiar',        NULL, 820.00,  1390.00),
    ('750100300009', 'Tenis Tenis/Pádel Clay Court 26 MX',  'Calzado', 11, 'Asics MX',         'Suela espiga con estabilizador lateral anti-torsión',               NULL, 1290.00, 2150.00),
    ('750100300010', 'Tenis Maratón Carbon Speed 27 MX',    'Calzado', 6,  'Asics MX',         'Mediasuela ultraligera de alto retorno de energía',                 NULL, 1790.00, 2990.00),
    ('750100300011', 'Sandalias Alberca Antideslizantes 26','Calzado', 25, 'Speedo MX',        'Suela drenante de EVA moldeada en una sola pieza',                  NULL, 240.00,  449.00),
    ('750100300012', 'Sandalias Recuperación Post-Entreno 27','Calzado', 20,'Nike Footwear',   'Plantilla anatómica suave de doble densidad',                       NULL, 310.00,  579.00),
    ('750100300013', 'Botín Fútbol Sala Indoor 26 MX',      'Calzado', 12, 'Joma Sport',       'Suela de goma non-marking para duela y gimnasio',                   NULL, 760.00,  1290.00),
    ('750100300014', 'Tenis Caminata Comfort Walk 25 MX',   'Calzado', 15, 'Skechers Sport',   'Plantilla Memory Foam ventilada ultra cómoda',                      NULL, 790.00,  1349.00),
    ('750100300015', 'Botas Senderismo Waterproof 27 MX',   'Calzado', 7,  'Columbia Sport',   'Membrana impermeable y suela de tracción profunda',                 NULL, 1650.00, 2790.00),
    ('750100300016', 'Tenis Juvenil Multideporte 22 MX',    'Calzado', 19, 'Puma Footwear',    'Cierre con velcro y agujeta elástica, suela flexible',              NULL, 620.00,  1090.00),
    ('750100300017', 'Zapatillas Ciclismo Ruta SPD 27 MX',  'Calzado', 8,  'Shimano MX',       'Suela rígida compatible con calas SPD-SL y doble ajuste',           NULL, 1490.00, 2450.00),
    ('750100300018', 'Tenis Voleibol Salto Pro 25 MX',      'Calzado', 10, 'Asics MX',         'Gel amortiguador delantero y trasero para aterrizajes',             NULL, 1340.00, 2249.00),
    ('750100300019', 'Botas Boxeo Ligeras Caña Media 27 MX','Calzado', 6,  'Everlast MX',      'Malla respirable con suela delgada de máximo agarre en lona',       NULL, 1190.00, 1950.00),
    ('750100300020', 'Zapatos Acuáticos Neopreno 26 MX',    'Calzado', 22, 'Speedo MX',        'Secado rápido con suela antiderrapante para rocas y alberca',       NULL, 270.00,  499.00),

    -- -----------------------------------------------------------------
    -- Categoría 4: Suplementos (20 registros)
    -- -----------------------------------------------------------------
    ('750100400001', 'Proteína Whey Isolate Chocolate 2 lb', 'Suplementos', 18, 'Optimum Nutrition', '25 g de proteína por porción, bajo en carbohidratos',         '2027-09-30', 680.00,  1090.00),
    ('750100400002', 'Proteína Whey Vainilla 5 lb',          'Suplementos', 10, 'Optimum Nutrition', '73 porciones, 5.5 g BCAA naturales por toma',                 '2027-11-15', 1350.00, 2150.00),
    ('750100400003', 'Creatina Monohidratada 300 g',         'Suplementos', 28, 'MuscleTech MX',     'Micronizada 100% pura sin sabor, 60 servicios',               '2028-03-20', 290.00,  499.00),
    ('750100400004', 'Pre-Entreno Explosive Berry 30 serv',  'Suplementos', 20, 'Cellucor MX',       'Con beta-alanina, citrulina y 150 mg de cafeína',             '2027-08-10', 390.00,  679.00),
    ('750100400005', 'BCAA 2:1:1 Sandía 400 g',              'Suplementos', 19, 'BPI Sports',        'Aminoácidos ramificados más electrolitos para hidratación',   '2027-10-25', 340.00,  589.00),
    ('750100400006', 'Proteína Vegana Guisante Cacao 1 kg',  'Suplementos', 14, 'Birdman MX',        '22 g de proteína vegetal orgánica sin lactosa ni soya',       '2027-07-18', 510.00,  849.00),
    ('750100400007', 'L-Glutamina Pura Recuperación 300 g',  'Suplementos', 16, 'MuscleTech MX',     'Apoyo muscular y digestivo post-entrenamiento, sin sabor',    '2028-01-30', 260.00,  449.00),
    ('750100400008', 'Multivitamínico Deportivo 90 Tabs',    'Suplementos', 24, 'GNC Pro',           'Complejo B, vitamina D3, zinc y magnesio para atletas',       '2027-12-20', 240.00,  429.00),
    ('750100400009', 'Omega 3 Aceite de Pescado 120 Cáps',   'Suplementos', 26, 'GNC Pro',           '1000 mg EPA/DHA purificado libre de mercurio',                '2027-11-30', 220.00,  389.00),
    ('750100400010', 'Colágeno Hidrolizado Articular 400 g', 'Suplementos', 15, 'Birdman MX',        'Con ácido hialurónico y vitamina C para articulaciones',      '2027-06-30', 310.00,  539.00),
    ('750100400011', 'Ganador de Peso Mass Gainer 6 lb',     'Suplementos', 8,  'Dymatize MX',       '50 g proteína y carbohidratos complejos por porción',         '2027-09-12', 890.00,  1490.00),
    ('750100400012', 'L-Carnitina Líquida Limón 473 ml',     'Suplementos', 22, 'BPI Sports',        '1500 mg por porción, sin azúcar añadida',                     '2027-05-15', 230.00,  399.00),
    ('750100400013', 'Magnesio + Zinc + B6 ZMA 90 Cáps',     'Suplementos', 17, 'Optimum Nutrition', 'Favorece descanso nocturno y recuperación muscular',          '2028-02-14', 275.00,  479.00),
    ('750100400014', 'Caseína Micelar Nocturna Chocolate 2lb','Suplementos', 11, 'Dymatize MX',      'Proteína de absorción lenta ideal antes de dormir',           '2027-10-05', 690.00,  1120.00),
    ('750100400015', 'Electrolitos en Polvo Citrus 30 sobres','Suplementos', 30, 'HydraPro MX',      'Sodio, potasio y magnesio sin azúcar para resistencia',       '2027-04-20', 210.00,  369.00),
    ('750100400016', 'Cafeína Anhidra 200 mg (100 Tabs)',    'Suplementos', 25, 'AllMax MX',         'Energía limpia previa al entrenamiento, 100 tabletas',        '2028-04-30', 140.00,  259.00),
    ('750100400017', 'Citrulina Malato 2:1 Pura 250 g',      'Suplementos', 13, 'AllMax MX',         'Mejora flujo sanguíneo y resistencia aeróbica',               '2027-12-10', 280.00,  489.00),
    ('750100400018', 'Beta-Alanina Pura 200 g',              'Suplementos', 14, 'MuscleTech MX',     'Retrasa la fatiga muscular en series de alta intensidad',     '2027-12-28', 245.00,  429.00),
    ('750100400019', 'Proteína Whey Fresa Light 2 lb',       'Suplementos', 16, 'Optimum Nutrition', 'Fácil disolución en agua o leche, 24 g proteína',             '2026-12-28', 660.00,  1050.00),
    ('750100400020', 'Glucosamina + Condroitina 90 Tabs',    'Suplementos', 20, 'GNC Pro',           'Soporte para tendones, cartílagos y rodillas',                '2027-08-22', 265.00,  459.00),

    -- -----------------------------------------------------------------
    -- Categoría 5: Accesorios (20 registros)
    -- -----------------------------------------------------------------
    ('750100500001', 'Mochila Deportiva 30L Impermeable',    'Accesorios', 18, 'Nike Accessories',  'Compartimento para calzado y bolsillo térmico para botella',        NULL, 480.00,  849.00),
    ('750100500002', 'Maleta Gym Duffel 45L Negra',          'Accesorios', 14, 'Under Armour MX',   'Base resistente al agua con correa acolchada removible',            NULL, 560.00,  979.00),
    ('750100500003', 'Termo Acero Inoxidable 1 Litro',       'Accesorios', 32, 'HydroSport',        'Doble pared aislante: 24 h frío / 12 h caliente',                   NULL, 220.00,  399.00),
    ('750100500004', 'Shaker Mezclador 700 ml Anti-Derrame', 'Accesorios', 45, 'BlenderBottle MX',  'Incluye esfera mezcladora de acero, libre de BPA',                  NULL, 115.00,  219.00),
    ('750100500005', 'Guantes de Gimnasio Muñequera M',      'Accesorios', 26, 'Harbinger MX',      'Palma acolchada antideslizante con soporte de muñeca',              NULL, 190.00,  349.00),
    ('750100500006', 'Cinturón Lumbar Levantamiento L',      'Accesorios', 12, 'Harbinger MX',      'Nylon reforzado con hebilla de acero para sentadilla/peso muerto',  NULL, 380.00,  659.00),
    ('750100500007', 'Straps de Levantamiento Acolchados',   'Accesorios', 30, 'FitForce Pro',      'Algodón grueso con neopreno para mayor agarre',                     NULL, 130.00,  249.00),
    ('750100500008', 'Rodilleras Neopreno Compresión 5mm',   'Accesorios', 20, 'CrossPro',          'Par de rodilleras deportivas para estabilidad articular',           NULL, 290.00,  529.00),
    ('750100500009', 'Espinilleras Fútbol Ligeras Adulto',   'Accesorios', 28, 'Adidas Accessories','Carcasa rígida anatómica con mangas de sujeción',                   NULL, 160.00,  299.00),
    ('750100500010', 'Guantes de Portero Látex Grip Talla 9','Accesorios', 11, 'Rinat MX',          'Palma de látex alemán con varillas de protección en dedos',         NULL, 450.00,  799.00),
    ('750100500011', 'Goggles Natación Anti-Empañante UV',   'Accesorios', 24, 'Speedo MX',         'Puente nasal intercambiable y sello de silicón suave',              NULL, 210.00,  389.00),
    ('750100500012', 'Gorra Natación Silicón Hidrodinámica', 'Accesorios', 35, 'Speedo MX',         'Silicón elástico resistente al desgarro',                           NULL, 110.00,  219.00),
    ('750100500013', 'Bomba Manual Doble Acción + Agujas',   'Accesorios', 36, 'Wilson Sports',     'Infla balones en ambos sentidos, incluye 3 válvulas',               NULL, 85.00,   169.00),
    ('750100500014', 'Toalla Microfibra Secado Rápido 120cm','Accesorios', 30, 'ZenSport',          'Ultracompacta con estuche respirable para alberca o gym',           NULL, 140.00,  269.00),
    ('750100500015', 'Cangurera Running Impermeable',        'Accesorios', 27, 'Nike Accessories',  'Salida para audífonos, elástico ajustable y cinta reflejante',      NULL, 175.00,  329.00),
    ('750100500016', 'Reloj Cronómetro Deportivo Resistente','Accesorios', 16, 'Casio Sport',       'Resistencia al agua 50 m, cronómetro 1/100 s y alarma',             NULL, 390.00,  699.00),
    ('750100500017', 'Vendas Elásticas Boxeo 4.5 m (Par)',   'Accesorios', 40, 'Everlast MX',       'Algodón semi-elástico con presilla para pulgar y velcro',           NULL, 95.00,   189.00),
    ('750100500018', 'Protector Bucal Deportivo Termomoldeable','Accesorios',32,'Everlast MX',      'Doble capa amortiguadora con estuche ventilado',                    NULL, 80.00,   159.00),
    ('750100500019', 'Cinta Kinesiológica 5 cm x 5 m',       'Accesorios', 38, 'KT Tape MX',        'Adhesivo resistente al agua y sudor para soporte muscular',         NULL, 120.00,  229.00),
    ('750100500020', 'Candado Combinación 4 Dígitos Locker', 'Accesorios', 29, 'MasterLock MX',     'Cuerpo metálico reforzado para casilleros de gimnasio',             NULL, 110.00,  219.00),

    -- -----------------------------------------------------------------
    -- Categoría 6: Supermercado (20 registros)
    -- -----------------------------------------------------------------
    ('750100600001', 'Bebida Isotónica Mora Azul 600 ml',    'Supermercado', 60, 'Gatorade MX',       'Reposición rápida de electrolitos y carbohidratos',           '2027-06-15', 16.00,   28.00),
    ('750100600002', 'Bebida Isotónica Naranja 600 ml',      'Supermercado', 55, 'Gatorade MX',       'Sabor naranja clásico con sodio y potasio',                   '2027-06-20', 16.00,   28.00),
    ('750100600003', 'Bebida Hidratante Sin Azúcar Lima 600ml','Supermercado',50,'Powerade Zero',     'Cero calorías con vitaminas B3, B6 y B12',                    '2027-07-10', 15.50,   27.00),
    ('750100600004', 'Suero Oral Deportivo Manzana 625 ml',  'Supermercado', 48, 'Electrolit MX',     'Fórmula hidratante grado médico con glucosa y minerales',     '2027-09-18', 18.00,   32.00),
    ('750100600005', 'Suero Oral Deportivo Coco 625 ml',     'Supermercado', 44, 'Electrolit MX',     'Hidratación intensiva sabor coco frío',                       '2027-09-25', 18.00,   32.00),
    ('750100600006', 'Agua Mineral Natural 1 Litro',         'Supermercado', 70, 'Ciel / BonaSport',  'Agua purificada baja en sodio con tapa deportiva',            '2028-01-15', 9.00,    18.00),
    ('750100600007', 'Agua Alcalina pH 8.5 Botella 1 L',     'Supermercado', 40, 'Zoé Water MX',      'Agua alcalina ionizada ideal para hidratación diaria',        '2027-12-05', 14.00,   26.00),
    ('750100600008', 'Barra de Proteína Cookies & Cream 60g','Supermercado', 36, 'Quest Nutrition',   '20 g de proteína, 1 g azúcar, alta en fibra',                 '2027-04-30', 34.00,   58.00),
    ('750100600009', 'Barra de Proteína Chocolate Cacahuate','Supermercado', 35, 'Quest Nutrition',   '20 g de proteína de suero aislado y trozos de cacahuate',     '2027-05-12', 34.00,   58.00),
    ('750100600010', 'Barra Energética Avena y Miel 45 g',   'Supermercado', 45, 'Nature Valley MX',  'Avena integral energética ideal pre-carrera',                 '2027-03-28', 12.00,   22.00),
    ('750100600011', 'Gel Energético Runners Cítrico 32 g',  'Supermercado', 40, 'GU Energy MX',      'Carbohidratos rápidos + aminoácidos para fondo y maratón',    '2027-08-14', 28.00,   49.00),
    ('750100600012', 'Gel Energético Frutos Rojos + Cafeína','Supermercado', 38, 'GU Energy MX',      'Incluye 20 mg de cafeína para km finales',                    '2027-08-19', 29.00,   52.00),
    ('750100600013', 'Crema de Cacahuate Natural 450 g',     'Supermercado', 24, 'FitNut MX',         '100% cacahuate tostado sin azúcar ni aceites añadidos',       '2027-07-01', 62.00,   105.00),
    ('750100600014', 'Crema de Almendra Tostada 300 g',      'Supermercado', 18, 'FitNut MX',         'Fuente natural de grasas saludables y vitamina E',            '2027-06-22', 95.00,   159.00),
    ('750100600015', 'Mix Frutos Secos y Arándanos 200 g',   'Supermercado', 30, 'VerdeValle Fit',    'Almendra, nuez, pepita y arándano deshidratado',              '2027-03-15', 42.00,   75.00),
    ('750100600016', 'Avena Proteica Instantánea Vainilla 400g','Supermercado',22,'Quaker Fit',       'Avena integral adicionada con proteína aislada',              '2027-05-30', 54.00,   92.00),
    ('750100600017', 'Bebida Proteica Ready-to-Drink 330 ml','Supermercado', 32, 'MuscleMilk MX',     '25 g de proteína lista para tomar, sabor chocolate',          '2027-02-28', 38.00,   65.00),
    ('750100600018', 'Té Verde Energético Matcha Lata 355ml','Supermercado', 34, 'MatchaFit MX',      'Antioxidantes naturales sin azúcar refinada',                 '2027-07-30', 22.00,   39.00),
    ('750100600019', 'Leche de Almendra Sin Azúcar 1 L',     'Supermercado', 25, 'Silk Fit MX',       'Bebida vegetal fortificada con calcio y vitamina D',          '2026-12-26', 32.00,   54.00),
    ('750100600020', 'Galletas Arroz Inflado Integral 140g', 'Supermercado', 30, 'Sanissimo Fit',     'Snack ligero bajo en calorías libre de gluten',               '2027-04-10', 21.00,   38.00);
