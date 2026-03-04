#!/bin/bash
# Wrapper for installing theme assets via Drush script.

set -euo pipefail

if command -v drush >/dev/null 2>&1; then
  drush scr recipes/recipe_ahs_toc/drush/install_theme_assets.php
  exit 0
fi

if command -v ddev >/dev/null 2>&1; then
  ddev drush scr recipes/recipe_ahs_toc/drush/install_theme_assets.php
  exit 0
fi

echo "Error: neither 'drush' nor 'ddev' was found in PATH."
exit 1
