#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

echo "1) PHP lint..."
find "$ROOT_DIR" -name "*.php" -print0 | xargs -0 -n1 php -l

echo "2) JS syntax check..."
if command -v node >/dev/null 2>&1; then
  node --check "$ROOT_DIR/assets/js/frontend.js"
  node --check "$ROOT_DIR/assets/js/blocks-editor.js"
  node --check "$ROOT_DIR/assets/js/admin.js"
fi

echo "3) Running unit tests..."
php "$ROOT_DIR/tests/test_sss.php"
