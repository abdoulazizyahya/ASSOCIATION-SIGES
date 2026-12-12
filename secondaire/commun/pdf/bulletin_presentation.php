<?php
// =====================================================================
//  secondaire/commun/pdf/bulletin_presentation.php — présentation commune
//  des bulletins du secondaire GÉNÉRAL (06/11/2026, demande de lisibilité) :
//   - police condensée Roboto Condensed (licence Apache 2.0, font/robotoc*)
//     à la place d'Arial : plus de texte par ligne à taille égale ;
//   - en-tête (République, devise, région, département, arrondissement, nom
//     de l'école en gras sur une ligne, B.P. / tél. / e-mail sur une ligne),
//     logo agrandi, immatriculation en dessous ;
//   - intitulé du trimestre en toutes lettres (« PREMIER TRIMESTRE »).
//  Le technique et le primaire n'utilisent pas ce fichier.
// =====================================================================

// À utiliser dans la classe FPDF du bulletin (use BulletinPoliceCondensee;) :
// tout SetFont('Arial', …) dessine en Roboto Condensed, mesures comprises.
trait BulletinPoliceCondensee
{
    private bool $police_condensee_ok = false;

    function SetFont($family, $style = '', $size = 0)
    {
        if (strcasecmp((string) $family, 'Arial') === 0 && $this->siges_police && $this->siges_police !== 'robotoc') {
            $family = $this->siges_police;   // Apparence des documents (11/11/2026)
        } elseif (strcasecmp((string) $family, 'Arial') === 0) {
            if (!$this->police_condensee_ok) {
                foreach (['' => 'robotoc', 'B' => 'robotocb', 'I' => 'robotoci', 'BI' => 'robotocbi'] as $st => $f) {
                    $this->AddFont('RobotoC', $st, $f . '.php', __DIR__ . '/font/');
                }
                $this->police_condensee_ok = true;
            }
            $family = 'RobotoC';
        }
        parent::SetFont($family, $style, $size);
    }

    // Filigrane (06/11/2026) : il est dessiné en fond de page, et les cases
    // remplies de BLANC le cachaient entièrement. Un remplissage blanc n'est
    // donc plus peint (la case reste transparente, bordure conservée) ; les
    // couleurs (échec, bandeaux, lignes grisées) restent peintes.
    private function remplissage_blanc(): bool
    {
        return in_array($this->FillColor, ['1.000 g', '1.000 1.000 1.000 rg'], true);
    }

    function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
    {
        parent::Cell($w, $h, $txt, $border, $ln, $align, $fill && !$this->remplissage_blanc(), $link);
    }

    // Images (logo, filigrane, photo) réduites avant intégration (12/12/2026) :
    // fichier PDF plus léger, rendu identique à l'impression. Type
    // explicite gardé : la copie a le même format que l'original.
    function Image($file, $x = null, $y = null, $w = 0, $h = 0, $type = '', $link = '')
    {
        if (function_exists('pdf_image_legere') && is_string($file) && is_file($file)) $file = pdf_image_legere($file);
        parent::Image($file, $x, $y, $w, $h, $type, $link);
    }

    function Rect($x, $y, $w, $h, $style = '')
    {
        $s = strtoupper((string) $style);
        if (str_contains($s, 'F') && $this->remplissage_blanc()) {
            if ($s === 'F') return;   // fond blanc seul : rien à dessiner
            $style = 'D';
        }
        parent::Rect($x, $y, $w, $h, $style);
    }
}

// « PREMIER TRIMESTRE », « DEUXIÈME TRIMESTRE »… (au lieu de « TRIMESTRE 1 »).
function bulletin_trimestre_titre(array $trim_info): string {
    $o = (int) ($trim_info['ordre'] ?? 0);
    return [1 => 'PREMIER TRIMESTRE', 2 => 'DEUXIÈME TRIMESTRE', 3 => 'TROISIÈME TRIMESTRE'][$o]
        ?? mb_strtoupper((string) ($trim_info['libelle'] ?? ''));
}

// Conversion UTF-8 → cp1252 du bulletin appelant (u() ou uc() selon le fichier).
function bulletin_txt(string $s): string {
    if (function_exists('u')) return u($s);
    if (function_exists('uc')) return uc($s);
    return (string) iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
}

// Plus grande taille (≤ $t_max, ≥ $t_min) à laquelle $txt tient dans $larg.
function bulletin_taille_ligne(FPDF $pdf, string $txt, string $style, float $larg, float $t_max, float $t_min = 5): float {
    for ($t = $t_max; $t > $t_min; $t -= 0.25) {
        $pdf->SetFont('Arial', $style, $t);
        if ($pdf->GetStringWidth($txt) <= $larg) return $t;
    }
    return $t_min;
}

// Bandeau du titre (pilule) : « BULLETIN SCOLAIRE DU PREMIER TRIMESTRE / First
// Term Report Card » sur une seule ligne, réduit ensemble si trop long. $fr et
// $en déjà permutés par bl() pour la section anglophone. Curseur sous le bandeau.
function bulletin_titre_bandeau(FPDF $pdf, float $ml, float $uw, string $fr, string $en): void {
    $y = $pdf->GetY();
    $h = 6;
    pdf_fill($pdf, 'bandeau_titre');
    pdf_draw($pdf, 'bordure_marque');
    $pdf->SetLineWidth(0.3);
    $pdf->RoundedRect($ml, $y, $uw, $h, $h / 2, 'FD');
    $t_fr = 13; $t_en = 10.5;
    do {
        $pdf->SetFont('Arial', 'BI', $t_fr); $w_fr = $pdf->GetStringWidth(bulletin_txt($fr . ' / '));
        $pdf->SetFont('Arial', 'I', $t_en);  $w_en = $pdf->GetStringWidth(bulletin_txt($en));
        if ($w_fr + $w_en <= $uw - 12 || $t_en <= 7) break;
        $t_fr -= 0.5; $t_en -= 0.5;
    } while (true);
    $pdf->SetTextColor(26, 60, 107);
    $pdf->SetXY($ml + ($uw - $w_fr - $w_en) / 2, $y);
    $pdf->SetFont('Arial', 'BI', $t_fr);
    $pdf->Cell($w_fr, $h, bulletin_txt($fr . ' / '), 0, 0, 'L');
    $pdf->SetFont('Arial', 'I', $t_en);
    $pdf->Cell($w_en, $h, bulletin_txt($en), 0, 0, 'L');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetLineWidth(0.2);
    $pdf->SetXY($ml, $y + $h);
}

// Cadre du bas (DÉCISION | OBSERVATIONS) prolongé jusque sous le copyright
// (06/11/2026) : sa bordure basse passe juste sous le copyright au lieu de
// couper le QR code ; la séparation centrale s'arrête au-dessus du copyright
// (elle le coupait sinon). Remplace le dernier Rect() de DÉCISION et le cadre
// MultiCell() d'OBSERVATIONS. $y_fill = bas des lignes de décision.
function bulletin_cadre_bas(FPDF $pdf, float $x, float $w_dec, float $w_obs, float $y_haut, float $y_fill, float $y_bas): void {
    $y_coupe = $y_bas - 4.6;   // haut de la ligne du copyright
    $x_sep = $x + $w_dec; $x_fin = $x_sep + $w_obs;
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Line($x_sep, $y_haut, $x_fin, $y_haut);             // haut d'OBSERVATIONS
    $pdf->Line($x, $y_fill, $x, $y_bas);                       // bord gauche
    $pdf->Line($x_sep, $y_haut, $x_sep, $y_coupe);             // séparation centrale
    $pdf->Line($x_fin, $y_haut, $x_fin, $y_bas);               // bord droit
    $pdf->Line($x, $y_bas, $x_fin, $y_bas);                    // bas, sous le copyright
}

// En-tête du bulletin : bloc français à gauche, anglais à droite (inversés
// pour la section anglophone), logo au centre, immatriculation en dessous.
// Laisse le curseur sous l'immatriculation.
function bulletin_entete_reduit(FPDF $pdf, array $etab, float $ml, float $uw, string $logo_path): void {
    $col3 = $uw / 3;
    $y0   = 5.4;   // juste sous le cadre extérieur (4 mm)
    $bloc = function (float $x, bool $en) use ($pdf, $etab, $col3, $y0): float {
        $bp  = trim((string) ($etab['boite_postale'] ?? ''));
        $vil = trim((string) ($etab['ville'] ?? ''));
        $tel = trim((string) ($etab['telephone'] ?? ''));
        $mel = trim((string) ($etab['email'] ?? ''));
        // Coordonnées (12/12/2026) : B.P. et adresse (ville / quartier, même
        // sans B.P.), puis téléphone et e-mail ; sur une ligne si elle reste
        // lisible (≥ 6 pt), sinon sur deux. Une donnée vide n'est pas affichée.
        $adr = implode('  -  ', array_filter([$bp !== '' ? ($en ? 'P.O. Box ' : 'B.P. ') . $bp : '', $vil]));
        $joi = implode('  -  ', array_filter([$tel !== '' ? ($en ? 'Phone: ' : 'Tél. : ') . $tel : '', $mel !== '' ? ($en ? 'Email: ' : 'E-mail : ') . $mel : '']));
        $une = implode('  -  ', array_filter([$adr, $joi]));
        $contacts = ($adr !== '' && $joi !== '' && bulletin_taille_ligne($pdf, bulletin_txt($une), '', $col3 - 1, 6.8) < 6)
            ? [[$adr, '', 6.8, 2.9], [$joi, '', 6.8, 2.9]]
            : [[$une, '', 6.8, 3.1]];
        $lignes = [
            [$en ? 'REPUBLIC OF CAMEROON' : 'REPUBLIQUE DU CAMEROUN', 'B', 8, 3.4],
            [$en ? 'Peace - Work - Fatherland' : 'Paix - Travail - Patrie', 'I', 7, 3.1],
            [(string) ($en ? ($etab['region_en'] ?? '') : ($etab['region_fr'] ?? '')), '', 6.8, 3.0],
            [(string) ($en ? ($etab['division_en'] ?? '') : ($etab['departement_fr'] ?? '')), '', 6.8, 3.0],
            [(string) ($en ? ($etab['subdivision_en'] ?? '') : ($etab['arrondissement_fr'] ?? '')), '', 6.8, 3.0],
            [mb_strtoupper((string) ($en ? ($etab['nom_en'] ?? '') : ($etab['nom_fr'] ?? ''))), 'B', 11, 4.8],
            ...$contacts,
        ];
        $y = $y0;
        foreach ($lignes as [$txt, $st, $t_max, $h]) {
            $pdf->SetFont('Arial', $st, bulletin_taille_ligne($pdf, bulletin_txt($txt), $st, $col3 - 1, $t_max));
            $pdf->SetXY($x, $y);
            $pdf->Cell($col3, $h, bulletin_txt($txt), 0, 0, 'C');
            $y += $h;
        }
        return $y;
    };
    $en_gauche = function_exists('bulletin_en') && bulletin_en();   // section anglophone : anglais à gauche
    $y_fin = max($bloc($ml, $en_gauche), $bloc($ml + $col3 * 2, !$en_gauche)) + 0.3;

    // Logo : toute la hauteur de l'en-tête (proportions conservées).
    if ($logo_path !== '' && is_file($logo_path)) {
        pdf_logo_cadre($pdf, $logo_path, $ml + $col3 + ($col3 - 44) / 2, $y0, 44, $y_fin - $y0 - 0.3);
    } elseif (trim((string) ($etab['sigle'] ?? '')) !== '') {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY($ml + $col3 + ($col3 - 28) / 2, $y0 + 2);
        $pdf->Cell(28, $y_fin - $y0 - 4, bulletin_txt($etab['sigle']), 1, 0, 'C');
    }
    $pdf->SetFont('Arial', 'I', 6.5);
    $pdf->SetXY($ml, $y_fin);
    $pdf->Cell($uw, 3.2, bulletin_txt('IMMATRICULATION : ' . ($etab['immatriculation'] ?? '')), 0, 1, 'C');
}
