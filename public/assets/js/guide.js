const {
  Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell,
  Header, Footer, AlignmentType, HeadingLevel, BorderStyle, WidthType,
  ShadingType, VerticalAlign, PageNumber, PageBreak, LevelFormat,
  TableOfContents
} = require('docx');
const fs = require('fs');

// Palette de couleurs Premium (Modern Corporate)
const C = {
  navy:    "0F172A", // Ardoise très sombre
  blue:    "1E3A8A", // Bleu royal pro
  accent:  "2563EB", // Bleu vif MonKapi
  green:   "16A34A", // Vert succès
  orange:  "EA580C", // Orange alerte
  red:     "DC2626", // Rouge critique
  purple:  "7C3AED", // Violet technique
  grey:    "64748B", // Gris secondaire
  light:   "F8FAFC", // Fond clair universel
  lightGreen: "F0FDF4",
  lightOrange: "FFF7ED",
  lightRed:  "FEF2F2",
  white:   "FFFFFF",
  bgHead:  "0F172A",
};

// Helpers de typographie
function heading1(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_1,
    spacing: { before: 500, after: 250 },
    children: [new TextRun({ text, color: C.navy, bold: true, size: 36, font: "Arial" })]
  });
}

function heading2(text, color = C.blue) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_2,
    spacing: { before: 400, after: 180 },
    children: [new TextRun({ text, color, bold: true, size: 26, font: "Arial" })]
  });
}

function heading3(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_3,
    spacing: { before: 300, after: 120 },
    children: [new TextRun({ text, color: C.accent, bold: true, size: 22, font: "Arial" })]
  });
}

function para(runs, spacing = { before: 120, after: 120 }) {
  return new Paragraph({ spacing, lineSpacing: { before: 120, line: 360 }, children: Array.isArray(runs) ? runs : [runs] });
}

function txt(text, opts = {}) {
  return new TextRun({ text, font: "Arial", size: 22, ...opts });
}

function kw(text, color = C.accent) {
  return new TextRun({ text, font: "Arial", size: 22, bold: true, color });
}

function bullet(children, level = 0) {
  return new Paragraph({
    numbering: { reference: "bullets", level },
    spacing: { before: 80, after: 80 },
    children: Array.isArray(children) ? children : [children]
  });
}

function numbered(children, level = 0) {
  return new Paragraph({
    numbering: { reference: "numbers", level },
    spacing: { before: 80, after: 80 },
    children: Array.isArray(children) ? children : [children]
  });
}

function separator() {
  return new Paragraph({
    spacing: { before: 300, after: 300 },
    border: { bottom: { style: BorderStyle.SINGLE, size: 6, color: C.accent } },
    children: []
  });
}

function pageBreak() {
  return new Paragraph({ children: [new PageBreak()] });
}

// Composant : Encart d'illustration / Capture d'écran
function imagePlaceholder(title) {
  const brd = { style: BorderStyle.DASHED, size: 4, color: C.grey };
  return new Table({
    width: { size: 9026, type: WidthType.DXA },
    rows: [
      new TableRow({
        children: [
          new TableCell({
            borders: { top: brd, bottom: brd, left: brd, right: brd },
            shading: { fill: "F1F5F9", type: ShadingType.CLEAR },
            margins: { top: 300, bottom: 300 },
            verticalAlign: VerticalAlign.CENTER,
            children: [
              new Paragraph({ alignment: AlignmentType.CENTER, children: [
                new TextRun({ text: `📷 ILLUSTATION : ${title}`, font: "Arial", size: 20, bold: true, color: C.grey, italics: true })
              ]}),
              new Paragraph({ alignment: AlignmentType.CENTER, spacing: { before: 100 }, children: [
                new TextRun({ text: "[ Insérer ici la capture d'écran correspondante depuis l'interface ]", font: "Arial", size: 16, color: C.grey })
              ]})
            ]
          })
        ]
      })
    ],
    spacing: { after: 200 }
  });
}

// Callout / Boîte d'alerte ou d'info
function infoBox(label, text, bgColor = C.lightGreen, labelColor = C.green) {
  const brdLeft = { style: BorderStyle.SINGLE, size: 24, color: labelColor };
  const brdOther = { style: BorderStyle.SINGLE, size: 1, color: "E2E8F0" };
  return new Table({
    width: { size: 9026, type: WidthType.DXA },
    columnWidths: [1400, 7626],
    rows: [
      new TableRow({
        children: [
          new TableCell({
            borders: { left: brdLeft, top: brdOther, bottom: brdOther, right: { style: BorderStyle.NONE } },
            shading: { fill: bgColor, type: ShadingType.CLEAR },
            margins: { top: 150, bottom: 150, left: 150, right: 120 },
            verticalAlign: VerticalAlign.CENTER,
            children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: label, font: "Arial", size: 20, bold: true, color: labelColor })] })]
          }),
          new TableCell({
            borders: { right: brdOther, top: brdOther, bottom: brdOther, left: { style: BorderStyle.NONE } },
            shading: { fill: bgColor, type: ShadingType.CLEAR },
            margins: { top: 150, bottom: 150, left: 150, right: 150 },
            children: [new Paragraph({ children: [new TextRun({ text, font: "Arial", size: 21, color: C.navy })] })]
          })
        ]
      })
    ]
  });
}

// Gestionnaires de Tableaux
function tableHeaderRow(cells, widths) {
  return new TableRow({
    tableHeader: true,
    children: cells.map((c, i) => new TableCell({
      width: { size: widths[i], type: WidthType.DXA },
      shading: { fill: C.bgHead, type: ShadingType.CLEAR },
      margins: { top: 140, bottom: 140, left: 150, right: 150 },
      borders: {
        top: { style: BorderStyle.SINGLE, size: 1, color: C.bgHead },
        bottom: { style: BorderStyle.SINGLE, size: 6, color: C.accent },
        left: { style: BorderStyle.SINGLE, size: 1, color: "334155" },
        right: { style: BorderStyle.SINGLE, size: 1, color: "334155" },
      },
      verticalAlign: VerticalAlign.CENTER,
      children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: c, font: "Arial", size: 20, bold: true, color: C.white })] })]
    }))
  });
}

function tableDataRow(cells, widths, shade = C.white) {
  const brd = { style: BorderStyle.SINGLE, size: 1, color: "E2E8F0" };
  return new TableRow({
    children: cells.map((c, i) => new TableCell({
      width: { size: widths[i], type: WidthType.DXA },
      shading: { fill: shade, type: ShadingType.CLEAR },
      margins: { top: 120, bottom: 120, left: 150, right: 150 },
      borders: { top: brd, bottom: brd, left: brd, right: brd },
      verticalAlign: VerticalAlign.CENTER,
      children: [new Paragraph({ children: Array.isArray(c) ? c : [new TextRun({ text: c, font: "Arial", size: 20 })] })]
    }))
  });
}

// ===================== LE CONTENU =====================
const content = [];

// ── PAGE DE COUVERTURE PREMIUM ──
content.push(
  new Paragraph({ spacing: { before: 2400, after: 200 }, alignment: AlignmentType.CENTER, children: [
    new TextRun({ text: "MONKAPI COMMUNAUTÉ", font: "Arial", size: 24, bold: true, color: C.accent, tracking: 120 })
  ]}),
  new Paragraph({ spacing: { before: 200, after: 400 }, alignment: AlignmentType.CENTER, children: [
    new TextRun({ text: "GUIDE D'ADMINISTRATION", font: "Arial", size: 56, bold: true, color: C.navy })
  ]}),
  new Paragraph({ spacing: { before: 0, after: 600 }, alignment: AlignmentType.CENTER, children: [
    new TextRun({ text: "Gestion complète du Back-Office et de la modération", font: "Arial", size: 26, color: C.grey })
  ]}),
  new Paragraph({ spacing: { before: 0, after: 2400 }, alignment: AlignmentType.CENTER, children: [
    new TextRun({ text: "────────────────────────────────────────", font: "Arial", size: 20, color: C.accent })
  ]}),
  new Paragraph({ spacing: { before: 0, after: 150 }, alignment: AlignmentType.CENTER, children: [
    new TextRun({ text: "Version 1.0 — Document Confidentiel", font: "Arial", size: 22, color: C.red, bold: true })
  ]}),
  new Paragraph({ alignment: AlignmentType.CENTER, children: [
    new TextRun({ text: "Destiné exclusivement aux administrateurs de la plateforme.", font: "Arial", size: 20, color: C.grey, italics: true })
  ]}),
  pageBreak()
);

// ── TABLE DES MATIÈRES ──
content.push(
  heading1("Table des matières"),
  new TableOfContents("Sommaire", { hyperlink: true, headingStyleRange: "1-3" }),
  pageBreak()
);

// ── SECTION 1 ──
content.push(
  heading1("1. Présentation du Back-Office MonKapi"),
  para([txt("Le back-office "), kw("MonKapi Communauté"), txt(" est l'espace d'administration centralisé sécurisé. Il permet de piloter efficacement la dynamique participative de l'application : traitement des suggestions utilisateurs, mise à jour de la FAQ globale, et analyse des performances opérationnelles.")]),
  separator(),

  heading2("1.1 Architecture des pages admin"),
  para([txt("L'arborescence technique comprend "), kw("4 modules majeurs"), txt(" interconnectés :")]),
  new Table({
    width: { size: 9026, type: WidthType.DXA },
    columnWidths: [2200, 3200, 3626],
    rows: [
      tableHeaderRow(["Nom Fichier", "URL d'accès", "Périmètre fonctionnel"], [2200, 3200, 3626]),
      tableDataRow(["dashboard.php", "/admin/dashboard.php", "KPIs globaux et synthèses graphiques"], [2200, 3200, 3626], "F8FAFC"),
      tableDataRow(["idees.php", "/admin/idees.php", "Modération et statut des propositions"], [2200, 3200, 3626]),
      tableDataRow(["faqs.php", "/admin/faqs.php", "Création rapide et métriques d'utilité FAQ"], [2200, 3200, 3626], "F8FAFC"),
      tableDataRow(["faq.php", "/admin/faq.php", "Ordonnancement avancé et catégorisation"], [2200, 3200, 3626]),
    ]
  }),
  new Paragraph({ spacing: { before: 300 } }),
  imagePlaceholder("Vue d'ensemble de la navigation de l'administration"),
  pageBreak()
);

// ── SECTION 2 ──
content.push(
  heading1("2. Connexion et Sécurité des sessions"),
  heading2("2.1 Authentification"),
  para([txt("L'accès au panneau s'effectue obligatoirement via l'URL sécurisée : "), kw("/admin/login.php", C.purple)]),
  imagePlaceholder("Formulaire de connexion Admin"),
  
  new Paragraph({ spacing: { before: 150 } }),
  numbered([txt("Renseignez l'adresse email professionnelle rattachée au compte admin.")]),
  numbered([txt("Saisissez le mot de passe de sécurité complexe.")]),
  numbered([txt("Soumettez le formulaire. En cas d'alignement, la session s'ouvre sur le Dashboard.")]),
  
  new Paragraph({ spacing: { before: 250 } }),
  infoBox("SÉCURITÉ RECOMMANDÉE", "Toutes les requêtes d'envoi (POST) intègrent une clé de validation jetable unique (Jeton CSRF) empêchant les injections tierces. Ne restez jamais connecté sur un réseau public sans VPN.", C.lightRed, C.red),
  pageBreak()
);

// ── SECTION 3 ──
content.push(
  heading1("3. Gestion de l'Interface et Responsive"),
  heading2("3.1 Volet de navigation latéral"),
  para([txt("Le fichier commun "), kw("admin-nav.php"), txt(" génère le menu dynamique. Celui-ci s'adapte automatiquement à la taille de l'écran (Responsive Design).")]),
  bullet([kw("Sur Bureau :"), txt(" Menu persistant à gauche avec surbrillance bleue sur l'onglet actif.")]),
  bullet([kw("Sur Mobile :"), txt(" Menu masqué sous un bouton hamburger (☰) déclenchant un tiroir latéral superposé.")]),
  new Paragraph({ spacing: { before: 150 } }),
  imagePlaceholder("Comportement du menu Hamburger sur terminal mobile"),
  pageBreak()
);

// ── SECTION 4 ──
content.push(
  heading1("4. Tableau de Bord (dashboard.php)"),
  para([txt("Le Dashboard est configuré pour donner une visibilité instantanée sur la santé de la communauté.")]),
  
  heading2("4.1 Indicateurs de Performance (KPIs)"),
  new Table({
    width: { size: 9026, type: WidthType.DXA },
    columnWidths: [2800, 2800, 3426],
    rows: [
      tableHeaderRow(["Indicateur", "Description de la mesure", "Requête SQL implicite"], [2800, 2800, 3426]),
      tableDataRow(["Suggestions totales", "Volume historique global d'idées", "SELECT COUNT(*) FROM suggestions"], [2800, 2800, 3426], "F8FAFC"),
      tableDataRow(["En attente", "Idées entrantes non lues/traitées", "WHERE statut = 'recue'"], [2800, 2800, 3426]),
      tableDataRow(["Idées réalisées", "Projets adoptés et finalisés", "WHERE statut = 'realisee'"], [2800, 2800, 3426], "F8FAFC"),
      tableDataRow(["Satisfaction FAQ", "Ratio d'aide positive perçue", "utile_oui / total_votes"], [2800, 2800, 3426]),
    ]
  }),
  new Paragraph({ spacing: { before: 250 } }),
  imagePlaceholder("Graphique en barres de la répartition des statuts"),
  pageBreak()
);

// ── SECTION 5 ──
content.push(
  heading1("5. Gestion des Idées (idees.php)"),
  para([txt("L'administration des idées est cruciale. Chaque fiche utilisateur se présente sous forme de bloc dépliable optimisé.")]),
  
  heading2("5.1 Structure d'une fiche de modération"),
  imagePlaceholder("Aperçu d'une idée dépliée avec ses outils d'action"),
  
  heading2("5.2 Processus de modification et réponse officielle"),
  para([txt("Pour valider, rejeter ou modifier une idée, vous devez interagir avec les formulaires dédiés :")]),
  infoBox("CONSEIL ÉDITORIAL", "Lorsqu'un statut passe en 'refusee', rédigez systématiquement une réponse officielle polie et claire pour l'utilisateur. Une communication transparente réduit la frustration.", C.lightOrange, C.orange),
  new Paragraph({ spacing: { before: 150 } }),
  
  bullet([kw("Masquer du site :"), txt(" L'idée n'apparaît plus en public (idéal en cas de débordement ou de doublon) mais reste archivée en base de données.")]),
  bullet([kw("Suppression définitive :"), txt(" Supprime définitivement l'entité et ses données connexes. Une boîte de dialogue de confirmation vous protège des clics accidentels.")]),
  pageBreak()
);

// ── SECTION 6 ──
content.push(
  heading1("6. Gestion de la FAQ (faqs.php & faq.php)"),
  para([txt("Le centre d'aide ajuste automatiquement ses contenus selon l'indice de satisfaction des utilisateurs (Taux d'utilité).")]),
  
  heading2("6.1 Seuils de performance des articles"),
  new Table({
    width: { size: 9026, type: WidthType.DXA },
    columnWidths: [2500, 2500, 4026],
    rows: [
      tableHeaderRow(["Code Couleur Alerte", "Seuil Statistique", "Décision attendue"], [2500, 2500, 4026]),
      tableDataRow([[kw("VERT", C.green)], [txt("Supérieur à 70%")], [txt("Excellent niveau. Conserver et verrouiller.")]], [2500, 2500, 4026], "F8FAFC"),
      tableDataRow([[kw("ORANGE", C.orange)], [txt("Entre 40% et 69%")], [txt("Contenu ambigu. À reformuler rapidement.")]], [2500, 2500, 4026]),
      tableDataRow([[kw("ROUGE", C.red)], [txt("En dessous de 40%")], [txt("Hors-sujet ou obsolète. À restructurer.")]], [2500, 2500, 4026], "F8FAFC"),
    ]
  }),
  
  heading2("6.2 Ordonnancement précis"),
  para([txt("La page avancée "), kw("faq.php"), txt(" utilise un index numérique pour classer les éléments. L'astuce consiste à espacer vos index de 10 en 10 (0, 10, 20...) pour pouvoir intercaler un nouvel article plus tard sans devoir réécrire l'ensemble des positions.")]),
  imagePlaceholder("Formulaire d'édition avancée d'une FAQ par catégorie"),
  pageBreak()
);

// ── SECTION 7 ──
content.push(
  heading1("7. Bonnes Pratiques Complètes"),
  heading2("7.1 Routine de maintenance de l'administrateur"),
  bullet([kw("Chaque matin :"), txt(" Lecture et tri des idées au statut 'recue'.")]),
  bullet([kw("Chaque fin de semaine :"), txt(" Audit des articles FAQ tombés en alerte orange ou rouge.")]),
  bullet([kw("Fin de mois :"), txt(" Analyse des KPIs de satisfaction pour le rapport interne.")]),
  
  new Paragraph({ spacing: { before: 300 } }),
  separator(),
  new Paragraph({ alignment: AlignmentType.CENTER, children: [
    new TextRun({ text: "MonKapi Communauté © 2026 — Tous droits réservés. Document Interne.", font: "Arial", size: 18, color: C.grey, italics: true })
  ]})
);

// ===================== CONSTRUIRE LE DOCUMENT =====================
const doc = new Document({
  numbering: {
    config: [
      {
        reference: "bullets",
        levels: [{ level: 0, format: LevelFormat.BULLET, text: "•", alignment: AlignmentType.LEFT,
          style: { paragraph: { indent: { left: 720, hanging: 360 } } } }]
      },
      {
        reference: "numbers",
        levels: [{ level: 0, format: LevelFormat.DECIMAL, text: "%1.", alignment: AlignmentType.LEFT,
          style: { paragraph: { indent: { left: 720, hanging: 360 } } } }]
      }
    ]
  },
  styles: {
    default: { document: { run: { font: "Arial", size: 22, color: C.navy } } },
    paragraphStyles: [
      { id: "Heading1", name: "Heading 1", basedOn: "Normal", next: "Normal", quickFormat: true,
        run: { size: 36, bold: true, font: "Arial", color: C.navy },
        paragraph: { spacing: { before: 500, after: 250 }, outlineLevel: 0 } },
      { id: "Heading2", name: "Heading 2", basedOn: "Normal", next: "Normal", quickFormat: true,
        run: { size: 26, bold: true, font: "Arial", color: C.blue },
        paragraph: { spacing: { before: 400, after: 180 }, outlineLevel: 1 } },
      { id: "Heading3", name: "Heading 3", basedOn: "Normal", next: "Normal", quickFormat: true,
        run: { size: 22, bold: true, font: "Arial", color: C.accent },
        paragraph: { spacing: { before: 300, after: 120 }, outlineLevel: 2 } },
    ]
  },
  sections: [{
    properties: {
      page: {
        size: { width: 11906, height: 16838 }, // Format A4 standard
        margin: { top: 1400, right: 1400, bottom: 1400, left: 1400 } // Marges élégantes larges
      }
    },
    headers: {
      default: new Header({
        children: [new Paragraph({
          border: { bottom: { style: BorderStyle.SINGLE, size: 4, color: C.accent } },
          spacing: { after: 150 },
          children: [
            new TextRun({ text: "MonKapi — Manuel Technique Back-Office", font: "Arial", size: 16, color: C.grey }),
            new TextRun({ text: "\t", font: "Arial" }),
            new TextRun({ text: "CONFIDENTIEL INTERNE", font: "Arial", size: 16, bold: true, color: C.red }),
          ],
          tabStops: [{ type: "right", position: 9000 }]
        })]
      })
    },
    footers: {
      default: new Footer({
        children: [new Paragraph({
          border: { top: { style: BorderStyle.SINGLE, size: 4, color: "E2E8F0" } },
          spacing: { before: 150 },
          alignment: AlignmentType.CENTER,
          children: [
            new TextRun({ text: "Page ", font: "Arial", size: 16, color: C.grey }),
            new TextRun({ children: [PageNumber.CURRENT], font: "Arial", size: 16, color: C.grey }),
            new TextRun({ text: " sur ", font: "Arial", size: 16, color: C.grey }),
            new TextRun({ children: [PageNumber.TOTAL_PAGES], font: "Arial", size: 16, color: C.grey }),
          ]
        })]
      })
    },
    children: content
  }]
});

// Génération du fichier final
Packer.toBuffer(doc).then(buffer => {
  fs.writeFileSync('C:/xampp/htdocs/projet-monkapi/guide_admin_monkapi.docx', buffer);
  console.log('Fichier guide.docx généré avec succès avec un style professionnel !');
});