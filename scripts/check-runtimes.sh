#!/usr/bin/env bash

php_extensions=(
  bcmath
  ctype
  curl
  dom
  fileinfo
  gd
  mbstring
  openssl
  pcntl
  pdo_sqlite
  posix
  tokenizer
  xml
  zip
)

tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT

if ! command -v php >/dev/null 2>&1; then
  echo "  - PHP 8.3 or newer" >> "$tmp"
else
  if ! php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'; then
    echo "  - PHP 8.3 or newer (found: $(php -r 'echo PHP_VERSION;'))" >> "$tmp"
  fi
  for ext in "${php_extensions[@]}"; do
    if ! php -m | grep -qi "^${ext}$"; then
      echo "  - PHP extension: ${ext}" >> "$tmp"
    fi
  done
fi

if ! command -v composer >/dev/null 2>&1; then
  echo "  - Composer 2" >> "$tmp"
elif ! composer --version 2>/dev/null | grep -Eq 'Composer version 2\.'; then
  echo "  - Composer 2 (found: $(composer --version 2>/dev/null | head -n 1))" >> "$tmp"
fi

if ! command -v node >/dev/null 2>&1; then
  echo "  - Node.js 22.13 or newer" >> "$tmp"
elif ! node -e 'const [major, minor] = process.versions.node.split(".").map(Number); process.exit(major > 22 || (major === 22 && minor >= 13) ? 0 : 1);'; then
  echo "  - Node.js 22.13 or newer (found: $(node -v))" >> "$tmp"
fi

if ! command -v npm >/dev/null 2>&1; then
  echo "  - npm" >> "$tmp"
fi

if [ -s "$tmp" ]; then
  echo "Missing runtimes:"
  cat "$tmp"
  echo
  case "$(uname -s)" in
    Darwin)
      echo "On macOS:"
      echo "  xcode-select --install"
      echo "  brew install php composer node"
      ;;
    *)
      echo "On Fedora, for example:"
      echo "  sudo dnf install php-cli php-gd php-mbstring php-xml php-curl php-zip php-bcmath php-sqlite3 php-process composer"
      echo "Install Node.js 22.13 or newer with nvm or fnm."
      ;;
  esac
  exit 1
fi
