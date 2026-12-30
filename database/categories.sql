ALTER TABLE ema_posts ADD COLUMN IF NOT EXISTS category VARCHAR(80) NOT NULL DEFAULT 'Umum';
UPDATE ema_posts p JOIN ema_arsip_lokal a ON p.slug=a.slug_awal SET p.category=a.kategori,p.updated_at=p.updated_at WHERE p.category='Umum' AND p.created_at<'2021-01-01';
