<?php

declare(strict_types=1);

$projectRootCandidates = [
  getcwd(),
  dirname((string) DRUPAL_ROOT),
];

$projectRoot = NULL;
foreach ($projectRootCandidates as $candidate) {
  if (is_dir($candidate . '/recipes/recipe_ahs_toc') && is_dir($candidate . '/html/themes/custom/ahs_ext_theme')) {
    $projectRoot = $candidate;
    break;
  }
}

if ($projectRoot === NULL) {
  throw new RuntimeException('Could not determine project root containing recipes/recipe_ahs_toc and html/themes/custom/ahs_ext_theme.');
}

$recipeDir = $projectRoot . '/recipes/recipe_ahs_toc/theme-assets';
$themeDir = $projectRoot . '/html/themes/custom/ahs_ext_theme';

if (!is_dir($recipeDir)) {
  throw new RuntimeException('Theme assets directory not found: ' . $recipeDir);
}
if (!is_dir($themeDir)) {
  throw new RuntimeException('Theme directory not found: ' . $themeDir);
}

$copyRecursive = static function (string $source, string $destination) use (&$copyRecursive): void {
  if (is_dir($source)) {
    if (!is_dir($destination) && !mkdir($destination, 0775, TRUE) && !is_dir($destination)) {
      throw new RuntimeException('Failed creating directory: ' . $destination);
    }

    $items = scandir($source);
    if ($items === FALSE) {
      throw new RuntimeException('Failed reading directory: ' . $source);
    }

    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }
      $copyRecursive($source . '/' . $item, $destination . '/' . $item);
    }
    return;
  }

  $parent = dirname($destination);
  if (!is_dir($parent) && !mkdir($parent, 0775, TRUE) && !is_dir($parent)) {
    throw new RuntimeException('Failed creating parent directory: ' . $parent);
  }

  if (!copy($source, $destination)) {
    throw new RuntimeException('Failed copying file: ' . $source . ' -> ' . $destination);
  }
};

// --- Copy heading SDC component ---
print "Installing theme assets from {$recipeDir}\n";

$copyRecursive($recipeDir . '/components', $themeDir . '/components');
print "Copied components/\n";

$copyRecursive($recipeDir . '/templates', $themeDir . '/templates');
print "Copied templates/\n";

// --- Append TOC CSS to style.css ---
$cssSnippetFile = $recipeDir . '/toc.css';
$themeCssFile = $themeDir . '/css/style.css';

if (!file_exists($cssSnippetFile)) {
  throw new RuntimeException('CSS snippet file not found: ' . $cssSnippetFile);
}
if (!file_exists($themeCssFile)) {
  throw new RuntimeException('Theme CSS file not found: ' . $themeCssFile);
}

$snippetContent = (string) file_get_contents($cssSnippetFile);
$currentCss = (string) file_get_contents($themeCssFile);

// Use a unique marker to check if already appended.
if (strpos($currentCss, '.ahs-toc-heading') === FALSE) {
  $append = "\n" . trim($snippetContent) . "\n";
  if (file_put_contents($themeCssFile, rtrim($currentCss) . "\n" . $append) === FALSE) {
    throw new RuntimeException('Failed updating CSS file: ' . $themeCssFile);
  }
  print "Appended TOC styles to css/style.css\n";
}
else {
  print "TOC styles already present in css/style.css; skipping\n";
}

print "\nDone. Theme assets installed successfully.\n";
