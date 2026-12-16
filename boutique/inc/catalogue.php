<?php
/* Les premiers modèles ATHAR. Textes tirés des photos : la composition exacte reste à compléter dans le tableau de bord.
   [slug, ligne, nom FR, nom AR, couleur, description FR, description AR, vues] */
const CATALOGUE = [
    ['robe-argent', 'cer', 'Robe Argent', 'فستان فضّي', 'argent',
        'Robe portefeuille midi à sequins argentés. Décolleté en V, manches longues froncées à l’épaule, pan à nouer sur le côté.',
        'فستان ملفوف متوسط الطول بترتر فضّي. ياقة V، أكمام طويلة مزمومة عند الكتف ورباط على الجانب.', ['', '-detail']],
    ['robe-velours-bordeaux', 'cer', 'Robe Velours Bordeaux', 'فستان قطيفة خمري', 'bordeaux',
        'Robe fourreau midi en velours bordeaux. Une épaule dénudée, une manche longue.',
        'فستان ضيّق متوسط الطول من القطيفة الخمرية. كتف مكشوفة وكمّ طويل واحد.', ['', '-detail']],
    ['robe-safran', 'sig', 'Robe Safran', 'فستان زعفران', 'safran',
        'Robe midi évasée sans manches, en satin dégradé du jaune safran au brun. Col montant et plastron doré surpiqué.',
        'فستان واسع متوسط الطول بلا أكمام، من الساتان المتدرّج من الزعفراني إلى البني. ياقة عالية وصدرية ذهبية مدروزة.', ['', '-detail']],
    ['abaya-mosaique', 'cer', 'Abaya Mosaïque', 'عباية فسيفساء', 'noir',
        'Abaya longue en velours noir. Empiècement, devant et poignets en sequins multicolores à chevrons, col montant, fermeture zippée sur toute la longueur.',
        'عباية طويلة من القطيفة السوداء. الصدر والواجهة والمعصمان بترتر متعدد الألوان، ياقة عالية وسحّاب على كامل الطول.', ['', '-detail', '-dos']],
    ['ensemble-safran', 'sig', 'Ensemble Safran', 'طقم زعفران', 'safran',
        'Tunique à manches larges et pantalon ample assortis, en satin dégradé du jaune safran au brun. Col montant et plastron doré.',
        'تونيك بأكمام واسعة مع سروال فضفاض، من الساتان المتدرّج من الزعفراني إلى البني. ياقة عالية وصدرية ذهبية.', ['', '-detail']],
    ['veste-feston', 'sig', 'Veste Feston', 'سترة بسفيفة سوداء', 'blanc',
        'Veste courte cintrée en tissu blanc texturé, bordée d’un galon noir festonné à l’encolure, au buste, à la taille et aux poignets.',
        'سترة قصيرة مخصّرة من قماش أبيض محبّب، بسفيفة سوداء متموّجة على الياقة والصدر والخصر والمعصمين.', ['', '-detail', '-dos']],
    ['robe-emeraude', 'cer', 'Robe Émeraude', 'فستان زمرّدي', 'emeraude',
        'Robe fourreau midi à fines bretelles, rayée de sequins vert émeraude. Ourlet bordé de plumes.',
        'فستان ضيّق متوسط الطول بحمّالات رفيعة وخطوط من الترتر الأخضر الزمرّدي. حاشية مزيّنة بالريش.', ['', '-detail']],
    ['ensemble-sequins-or', 'cer', 'Ensemble Sequins Or', 'طقم ترتر ذهبي', 'or',
        'Veste portefeuille à manches évasées, ceinture à nouer et pantalon large assorti, entièrement en sequins or et gris.',
        'سترة ملفوفة بأكمام واسعة وحزام يُربط مع سروال واسع، كلّها بترتر ذهبي ورمادي.', ['', '-detail']],
    ['ensemble-bleu-nuit', 'sig', 'Ensemble Bleu Nuit', 'طقم أزرق ليلي', 'bleu',
        'Haut sans manches en brocart bleu à fleurs, col montant croisé, basque en pointes et longue ceinture à nouer. Pantalon noir très ample.',
        'قطعة علوية بلا أكمام من البروكار الأزرق المزهّر، ياقة عالية متقاطعة وحاشية مدبّبة وحزام طويل يُربط. سروال أسود واسع جداً.', ['', '-detail']],
];

/* Installation : modèles prêts mais masqués, sans prix ni stock, pour qu'aucune commande ne parte sur un prix non validé. */
function seed_catalogue(PDO $pdo): void {
    if ((int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() > 0) return;
    $ins = $pdo->prepare('INSERT INTO products (slug, line, name_fr, name_ar, desc_fr, desc_ar, mat_fr, mat_ar, price, colors, images, active, sort, created_at) VALUES (?,?,?,?,?,?,?,?,0,?,?,0,?,?)');
    foreach (CATALOGUE as $i => [$slug, $line, $fr, $ar, $col, $dfr, $dar, $vues])
        $ins->execute([$slug, $line, $fr, $ar, $dfr, $dar, '', '', json_encode([$col]), json_encode(array_map(fn($v) => "uploads/products/$slug$v.jpg", $vues)), $i, date('Y-m-d H:i:s')]);
}
