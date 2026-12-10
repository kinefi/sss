# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-10

### Added
- **Bölüm Bazlı Renk ve Görsel Özelleştirme:** Her SSS bölümü (kategori) için bağımsız vurgu rengi, başlık arka plan rengi, açıklama metni ve medya kütüphanesinden seçilebilen ayrım görseli desteği.
- **Canlı Bölüm Başlığı Önizlemesi:** Yönetim panelinde bölüm başlığı, açıklaması, renkleri ve görseli düzenlenirken anlık canlı önizleme kutusu.
- **Soru-Cevap Yönetim Modülü:** Zengin metin editörü (`wp_editor`), sıralama numarası, sayfa açılışında açık/kapalı varsayılan durumu ve tek tıkla düzenleme/silme arayüzü.
- **Sayfa İçi Canlı Arama & Filtreleme:** Türkçe karakter (`İ/i`, `Ş/ş`) duyarlı anlık arama kutusu, eşleşen sonuç sayacı, aramayı temizleme düğmesi ve tümünü aç/kapat kontrolü.
- **Gutenberg Bloğu:** `kinefi-sss/liste` Gutenberg bloğu (bölüm filtresi, canlı arama kutusu ve tümünü aç/kapat ayarlarıyla).
- **SEO & Erişilebilirlik:** Otomatik `schema.org/FAQPage` JSON-LD çıktısı, `aria-expanded` / `aria-controls` semantiği ve `#soru-slug` derin bağlantı (deep-link) desteği.
- **JSON İçe / Dışa Aktarma & CI/CD:** Tek tıkla JSON yedekleme/geri yükleme, WordPress 7.0+ ve PHP 8.4+ uyumluluğu, bağımlılıksız birim testleri ve GitHub Actions iş akışları.
