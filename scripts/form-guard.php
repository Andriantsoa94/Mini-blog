<?php
declare(strict_types=1);

/**
 * Audit, patch idempotent et génération de documentation pour les formulaires (Étape 4).
 *
 * Usage :
 *   php scripts/form-guard.php --check          (audit en lecture seule, défaut)
 *   php scripts/form-guard.php --fix            (patche les .twig sans toucher aux fichiers collègue)
 *   php scripts/form-guard.php --fix --force    (patche même les fichiers modifiés par le collègue)
 *   php scripts/form-guard.php --doc            (met à jour le tableau Étape 4 dans Flightphp-Avancement)
 */

$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$doFix = in_array('--fix', $args, true);
$doDoc = in_array('--doc', $args, true);
$force = in_array('--force', $args, true);

$norms = require $root . '/app/config/form_norms.php';

// 1. Détection Git des modifications du collègue
$myName = trim((string) shell_exec('git -C ' . escapeshellarg($root) . ' config user.name 2>/dev/null'));
$colleagueFiles = [];
$allTracked = glob($root . '/app/{views,controllers}/*.{twig,php}', GLOB_BRACE) ?: [];
foreach ($allTracked as $absPath) {
    $rel = ltrim(str_replace($root, '', $absPath), '/');
    $cmd = 'git -C ' . escapeshellarg($root) . ' log -n 1 --format="%an|%h|%s" -- ' . escapeshellarg($rel) . ' 2>/dev/null';
    $info = trim((string) shell_exec($cmd));
    if ($info !== '') {
        [$author, $hash, $subject] = array_pad(explode('|', $info, 3), 3, '');
        if ($myName !== '' && strcasecmp($author, $myName) !== 0) {
            $colleagueFiles[$rel] = ['author' => $author, 'hash' => $hash, 'subject' => $subject];
        }
    }
}

echo "=== FORM-GUARD AUDIT ===\n";
if ($colleagueFiles !== []) {
    echo "\n[MODIFS COLLÈGUE DÉTECTÉES (Git)]\n";
    foreach ($colleagueFiles as $rel => $meta) {
        echo "  - $rel (dernier commit: {$meta['hash']} par {$meta['author']} — {$meta['subject']})\n";
    }
}

// 2. Vérifier la présence de form-guard.js dans base.twig
$baseTwigPath = $root . '/app/views/base.twig';
$baseTwig = file_get_contents($baseTwigPath);
$hasGlobalJs = str_contains($baseTwig, '/js/form-guard.js');
echo "\n[GLOBAL]\n";
echo ($hasGlobalJs ? "  [OK]" : "  [MANQUANT]") . " app/views/base.twig : script anti-double-clic /js/form-guard.js\n";

$issuesCount = $hasGlobalJs ? 0 : 1;

// 3. Auditer (et éventuellement patcher) les formulaires normés
echo "\n[FORMULAIRES NORMÉS]\n";
foreach ($norms as $formName => $norm) {
    $viewRel = $norm['view'];
    $viewAbs = $root . '/' . $viewRel;
    $ctrlRel = $norm['controller'];
    $ctrlAbs = $root . '/' . $ctrlRel;

    $isColleagueView = isset($colleagueFiles[$viewRel]);
    $tagColleague = $isColleagueView ? ' [COLLÈGUE]' : '';
    echo "\n• $formName ($viewRel)$tagColleague\n";

    if (!file_exists($viewAbs)) {
        echo "  [ERREUR] Vue introuvable : $viewRel\n";
        $issuesCount++;
        continue;
    }

    $content = file_get_contents($viewAbs);
    $modified = false;

    // 3a. Jeton CSRF / anti-double envoi
    $hasToken = str_contains($content, 'name="_token"') || str_contains($content, 'csrf_token(');
    if ($hasToken) {
        echo "  [OK] Jeton anti-double envoi (_token)\n";
    } else {
        echo "  [MANQUANT] Jeton anti-double envoi (_token)\n";
        $issuesCount++;
        if ($doFix && (!$isColleagueView || $force)) {
            $content = preg_replace(
                '/(<form\b[^>]*method=["\']post["\'][^>]*>)/i',
                "$1\n                    {# @form-guard:token #}\n                    <input type=\"hidden\" name=\"_token\" value=\"{{ csrf_token('$formName') }}\">",
                $content,
                1
            );
            $modified = true;
        }
    }

    // 3b. Chaque champ défini dans form_norms.php
    foreach ($norm['fields'] as $field => $rules) {
        $patternField = '/<(input|select|textarea)\b[^>]*\bname=["\']' . preg_quote($field, '/') . '["\'][^>]*>/i';
        if (!preg_match($patternField, $content, $m)) {
            echo "  [MANQUANT] Champ '$field' introuvable dans la vue\n";
            $issuesCount++;
            continue;
        }
        $tag = $m[0];
        $fieldIssues = [];

        // Classe is-invalid
        $hasInvalidClass = str_contains($tag, "erreurs.$field");
        if (!$hasInvalidClass) {
            $fieldIssues[] = 'classe is-invalid';
        }

        // Bloc invalid-feedback
        $hasFeedback = (bool) preg_match('/erreurs\.' . preg_quote($field, '/') . '\s+is\s+defined.*invalid-feedback/s', $content);
        if (!$hasFeedback) {
            $fieldIssues[] = 'bloc invalid-feedback';
        }

        // Conservation de saisie
        if (!empty($rules['preserve'])) {
            $hasPreserve = str_contains($tag, "valeurs.$field") || str_contains($tag, "{{ $field }}") || str_contains($content, "valeurs.$field");
            if (!$hasPreserve) {
                $fieldIssues[] = 'conservation saisie';
            }
        }

        // Cohérence attributs HTML vs norme
        if (isset($rules['maxlength']) && !str_contains($tag, 'maxlength="' . $rules['maxlength'] . '"')) {
            $fieldIssues[] = "maxlength=\"{$rules['maxlength']}\"";
        }
        if (isset($rules['minlength']) && !str_contains($tag, 'minlength="' . $rules['minlength'] . '"')) {
            $fieldIssues[] = "minlength=\"{$rules['minlength']}\"";
        }
        if (isset($rules['min']) && !str_contains($tag, 'min="' . $rules['min'] . '"')) {
            $fieldIssues[] = "min=\"{$rules['min']}\"";
        }

        if ($fieldIssues === []) {
            echo "  [OK] Champ '$field'\n";
        } else {
            echo "  [MANQUANT] Champ '$field' : " . implode(', ', $fieldIssues) . "\n";
            $issuesCount += count($fieldIssues);

            if ($doFix && (!$isColleagueView || $force)) {
                $newTag = $tag;
                if (!$hasInvalidClass) {
                    $newTag = preg_replace(
                        '/\bclass=(["\'])([^"\']*)\1/',
                        'class=$1$2{{ erreurs.' . $field . ' is defined ? \' is-invalid\' : \'\' }}$1',
                        $newTag,
                        1
                    );
                }
                if (isset($rules['maxlength']) && preg_match('/\bmaxlength=["\']\d+["\']/', $newTag)) {
                    $newTag = preg_replace('/\bmaxlength=["\']\d+["\']/', 'maxlength="' . $rules['maxlength'] . '"', $newTag, 1);
                }
                if (isset($rules['minlength']) && preg_match('/\bminlength=["\']\d+["\']/', $newTag)) {
                    $newTag = preg_replace('/\bminlength=["\']\d+["\']/', 'minlength="' . $rules['minlength'] . '"', $newTag, 1);
                }
                if (isset($rules['min']) && preg_match('/\bmin=["\']\d+["\']/', $newTag)) {
                    $newTag = preg_replace('/\bmin=["\']\d+["\']/', 'min="' . $rules['min'] . '"', $newTag, 1);
                }
                if ($newTag !== $tag) {
                    $content = str_replace($tag, $newTag, $content);
                    $modified = true;
                }

                if (!$hasFeedback) {
                    $feedbackBlock = "\n                        {# @form-guard:error:$field #}\n                        {% if erreurs.$field is defined %}<div class=\"invalid-feedback\">{{ erreurs.$field }}</div>{% endif %}";
                    if (str_contains($content, $newTag)) {
                        // Cas spécial Bootstrap .input-group : ajouter has-validation et placer feedback dans .input-group
                        if (preg_match('/<div class="input-group">\s*' . preg_quote($newTag, '/') . '.*?<\/div>/s', $content, $ig)) {
                            $igNew = str_replace('<div class="input-group">', '<div class="input-group has-validation">', $ig[0]);
                            $igNew = preg_replace('/<\/div>$/', $feedbackBlock . "\n                        </div>", $igNew);
                            $content = str_replace($ig[0], $igNew, $content);
                        } elseif (str_starts_with(strtolower($newTag), '<select')) {
                            $content = preg_replace(
                                '/(' . preg_quote($newTag, '/') . '.*?<\/select>)/s',
                                '$1' . $feedbackBlock,
                                $content,
                                1
                            );
                        } else {
                            $content = str_replace($newTag, $newTag . $feedbackBlock, $content);
                        }
                        $modified = true;
                    }
                }
            }
        }
    }

    // 3c. Vérification côté contrôleur PHP
    if (file_exists($ctrlAbs)) {
        $ctrlCode = file_get_contents($ctrlAbs);
        $hasGuardVal = str_contains($ctrlCode, "FormGuard::valider('$formName'") || str_contains($ctrlCode, "FormGuard::valider(\"$formName\"");
        $hasGuardTok = str_contains($ctrlCode, "FormGuard::verifierJeton('$formName'") || str_contains($ctrlCode, "FormGuard::verifierJeton(\"$formName\"");
        $ctrlTag = isset($colleagueFiles[$ctrlRel]) ? ' [COLLÈGUE]' : '';
        echo ($hasGuardTok ? "  [OK]" : "  [MANQUANT]") . " Contrôleur ($ctrlRel)$ctrlTag : FormGuard::verifierJeton('$formName')\n";
        echo ($hasGuardVal ? "  [OK]" : "  [MANQUANT]") . " Contrôleur ($ctrlRel)$ctrlTag : FormGuard::valider('$formName')\n";
        if (!$hasGuardTok) $issuesCount++;
        if (!$hasGuardVal) $issuesCount++;
    }

    if ($modified) {
        file_put_contents($viewAbs, $content);
        echo "  [PATCHÉ] $viewRel mis à jour.\n";
    } elseif ($doFix && $isColleagueView && !$force) {
        echo "  [IGNORÉ] $viewRel modifié par le collègue (utilisez --force après vérification).\n";
    }
}

// 4. Autres formulaires POST non listés dans form_norms.php (ex: suppression, commandes)
$ignorePath = $root . '/app/config/form_guard_ignore.php';
$ignoredViews = file_exists($ignorePath) ? require $ignorePath : [];
$normViews = array_column($norms, 'view');
echo "\n[AUTRES FORMULAIRES POST NON NORMÉS]\n";
foreach (glob($root . '/app/views/*.twig') ?: [] as $abs) {
    $rel = ltrim(str_replace($root, '', $abs), '/');
    if (in_array($rel, $normViews, true)) {
        continue;
    }
    $twig = file_get_contents($abs);
    if (preg_match('/<form\b[^>]*method=["\']post["\']/i', $twig)) {
        $hasTok = str_contains($twig, 'name="_token"') || str_contains($twig, 'csrf_token(');
        $colTag = isset($colleagueFiles[$rel]) ? ' [COLLÈGUE]' : '';
        if (isset($ignoredViews[$rel]) && !$hasTok) {
            echo "  [IGNORÉ - JS] $rel$colTag : {$ignoredViews[$rel]}\n";
            continue;
        }
        echo ($hasTok ? "  [OK]" : "  [MANQUANT]") . " $rel$colTag : jeton anti-double envoi\n";
        if (!$hasTok) $issuesCount++;
    }
}

// 5. Génération du tableau Markdown pour Flightphp-Avancement-20261208.md
if ($doDoc) {
    $docPath = $root . '/Flightphp-Avancement-20261208.md';
    $doc = file_get_contents($docPath);

    $rows = [
        "| Formulaire | Règles de validation | Message d'erreur affiché |",
        "|---|---|---|",
    ];
    foreach ($norms as $formName => $norm) {
        $rulesDesc = [];
        $msgsDesc = [];
        foreach ($norm['fields'] as $field => $r) {
            $parts = [];
            if (!empty($r['required'])) $parts[] = 'obligatoire';
            if (!empty($r['required_on_create'])) $parts[] = 'obligatoire à la création';
            if (isset($r['minlength'])) $parts[] = "min {$r['minlength']} car.";
            if (isset($r['maxlength'])) $parts[] = "max {$r['maxlength']} car.";
            if (isset($r['min'])) $parts[] = ">= {$r['min']}";
            if (!empty($r['integer'])) $parts[] = 'entier';
            if (!empty($r['unique_note'])) $parts[] = $r['unique_note'];
            $rulesDesc[] = "`$field` (" . ($parts ? implode(', ', $parts) : 'optionnel') . ")";
            foreach (($r['messages'] ?? []) as $msg) {
                $msgsDesc[] = "« $msg »";
            }
        }
        $viewBase = basename($norm['view']);
        $rows[] = "| {$norm['label']} (`$viewBase`) | " . implode(' ; ', $rulesDesc) . " | " . ($msgsDesc ? implode(' / ', $msgsDesc) : '—') . " |";
    }
    $tableBlock = "<!-- @form-guard:doc-start -->\n" . implode("\n", $rows) . "\n<!-- @form-guard:doc-end -->";

    if (str_contains($doc, '<!-- @form-guard:doc-start -->')) {
        $doc = preg_replace('/<!-- @form-guard:doc-start -->.*?<!-- @form-guard:doc-end -->/s', $tableBlock, $doc, 1);
    } else {
        $doc = str_replace(
            "| Formulaire | Règles de validation | Message d'erreur affiché |\n|---|---|---|\n| … | … | … |",
            $tableBlock,
            $doc
        );
    }
    file_put_contents($docPath, $doc);
    echo "\n[DOC] Tableau Étape 4 mis à jour dans Flightphp-Avancement-20261208.md\n";
}

echo "\nTotal points à corriger : $issuesCount\n";
exit($issuesCount === 0 ? 0 : 1);
