# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-12

### Added
- **Update notifications:** once a day the plugin checks the latest GitHub release of `kinefi/sss`. When it is newer than the installed version, WordPress shows the normal "update available" notice on the Plugins screen, with the release notes under **View details**. Nothing is installed automatically; an administrator clicks **Update now**. "Check again" on the Updates screen refreshes the answer immediately.
- **Check now:** the settings tab shows the installed version and status, with a **Check for updates now** button. When an update is known, a notice also appears on the plugin's other admin tabs (without contacting GitHub on every page load).
- Optional "Have another question?" box below the list, linking to your contact page (set the URL in the settings).
- The plugin header now carries `Update URI`, so WordPress never offers an unrelated wordpress.org plugin of the same name as an update.

### Changed
- Admin menu is now named "Sıkça Sorulan Sorular" (was "Merak Edilenler").
- Uninstall always removes the update cache.

## [1.1.0] - 2026-12-10

### Fixed
- Global accent, header background and border colours had no effect on the site.
- Global "search box" and "expand all" settings were always overridden by the block.
- Turkish search failed for `İ`, `I` and `ı` (e.g. "istanbul" did not find "İstanbul").
- The block could not be selected normally in the editor (missing block wrapper).
- `FAQPage` data listed every question, even when the page showed a single section.
- Saving a question without an answer reported success and discarded the input.
- Importing incomplete JSON could wipe existing data; duplicate IDs are now made unique.
- Clearing a search now restores which questions were open; `#question` links also work after page load.
- A section filter with no questions no longer prints an empty search box.
- Answers consisting only of an image are accepted.

### Changed
- Block toggles follow the global settings until changed on that block.
- Deleting a section now says where its questions will move.
- `FAQPage` JSON-LD is printed in the footer, for the questions actually rendered.
- Settings text no longer promises Google rich results (retired May 2026).
- Admin code split into actions and per-tab views; forms post to `admin-post.php`; block described by `block.json`.
- Uninstall cleans every site of a multisite network when data removal is enabled.

### Added
- English (en_US) translation and Turkish README.
- WordPress security sniffs and a Gitleaks CLI secret scan in CI (no licence token needed); tag/version check on release.

## [1.0.0] - 2026-12-10

### Added
- **Bölüm Bazlı Renk ve Görsel Özelleştirme:** Her SSS bölümü (kategori) için bağımsız vurgu rengi, başlık arka plan rengi, açıklama metni ve medya kütüphanesinden seçilebilen ayrım görseli desteği.
- **Canlı Bölüm Başlığı Önizlemesi:** Yönetim panelinde bölüm başlığı, açıklaması, renkleri ve görseli düzenlenirken anlık canlı önizleme kutusu.
- **Soru-Cevap Yönetim Modülü:** Zengin metin editörü (`wp_editor`), sıralama numarası, sayfa açılışında açık/kapalı varsayılan durumu ve tek tıkla düzenleme/silme arayüzü.
- **Sayfa İçi Canlı Arama & Filtreleme:** Türkçe karakter (`İ/i`, `Ş/ş`) duyarlı anlık arama kutusu, eşleşen sonuç sayacı, aramayı temizleme düğmesi ve tümünü aç/kapat kontrolü.
- **Gutenberg Bloğu:** `kinefi-sss/liste` Gutenberg bloğu (bölüm filtresi, canlı arama kutusu ve tümünü aç/kapat ayarlarıyla).
- **SEO & Erişilebilirlik:** Otomatik `schema.org/FAQPage` JSON-LD çıktısı, `aria-expanded` / `aria-controls` semantiği ve `#soru-slug` derin bağlantı (deep-link) desteği.
- **JSON İçe / Dışa Aktarma & CI/CD:** Tek tıkla JSON yedekleme/geri yükleme, WordPress 7.0+ ve PHP 8.4+ uyumluluğu, bağımlılıksız birim testleri ve GitHub Actions iş akışları.
