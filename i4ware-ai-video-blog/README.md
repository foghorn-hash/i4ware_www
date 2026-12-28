# i4ware AI Video Blog

WordPress-lisäosa, joka laatii tuotetietojen pohjalta jäsennellyn videokäsikirjoituksen **Gemini Developer API:lla**, generoi 16:9 Full HD (1080p, 8 s/klippi) -videoklipit **Google Cloud Vertex AI Veo 3.1** -mallilla (`veo-3.1-generate-001`), yhdistää klipit **FFmpegillä** (varmentaa 1920×1080 + äänen **FFprobella**), lataa hyväksytyn videon jatkettavalla latauksella **YouTube Data API v3:lla** ja luo WordPress-artikkelin luonnoksen (`draft`) Gutenbergin YouTube-upotuslohkolla.

---

## 1. Asennus WordPressiin (Ubuntu-VPS)

1. Kopioi kansio `i4ware-ai-video-blog` kohdesivuston hakemistoon:
   ```bash
   wp-content/plugins/i4ware-ai-video-blog
   ```
2. Varmista, että tiedostojen omistajuus ja oikeudet vastaavat WordPressin PHP-käyttäjää (esim. `www-data` — älä anna kirjoitusoikeutta julkiseen verkkoon):
   ```bash
   sudo chown -R www-data:www-data /var/www/html/wp-content/plugins/i4ware-ai-video-blog
   ```
3. Luo väliaikaisille videoille ja lähdekuvien työkopioille yksityinen hakemisto **julkisen web-juuren ulkopuolelle**:
   ```bash
   sudo mkdir -p /var/lib/i4ware-aivb-private
   sudo chown www-data:www-data /var/lib/i4ware-aivb-private
   sudo chmod 750 /var/lib/i4ware-aivb-private
   ```
4. Aktivoi lisäosa WordPressin hallinnassa (**Lisäosat → i4ware AI Video Blog → Ota käyttöön**) tai WP-CLI:llä:
   ```bash
   wp plugin activate i4ware-ai-video-blog
   ```
   Aktivointi luo tietokantataulun `{$wpdb->prefix}i4ware_aivb_jobs`.

---

## 2. FFmpeg- ja FFprobe-vaatimukset Ubuntu-palvelimella

Moniklippisen videon yhdistäminen ja lopputuloksen (1920×1080 + säilynyt ääniraita) varmentaminen vaativat `ffmpeg`- ja `ffprobe`-työkalut.

```bash
sudo apt update
sudo apt install -y ffmpeg
```

Varmista toiminta täsmälleen sillä Linux-käyttäjällä, joka ajaa PHP:tä ja taustatöitä (yleensä `www-data`):

```bash
sudo -u www-data ffmpeg -version | head -n 1
sudo -u www-data ffprobe -version | head -n 1
```

Lisäosa suorittaa automaattisen `ffmpeg`/`ffprobe`-esitarkistuksen ennen maksullisen moniklippisen Veo-generoinnin käynnistämistä. Tarkista myös, ettei PHP:n `disable_functions` estä `exec`-funktiota ja että `openssl`-laajennus on käytössä.

---

## 3. Gemini Developer API -avaimen asetukset

1. Luo API-avain [Google AI Studiossa](https://aistudio.google.com/apikey).
2. Aseta avain `wp-config.php`-tiedostossa tai palvelimen ympäristömuuttujassa (suositeltu) tai lisäosan **Asetukset**-sivulla (tallennetaan AES-256-CBC-salattuna).
3. Oletustekstimalli on `gemini-3.5-flash-lite` (vaihdettavissa asetuksissa, automaattinen varamalliketju `gemini-3.5-flash` / `gemini-3.8-flash`).

---

## 4. Google Cloud Vertex AI (Veo 3.1) käyttöönotto

1. Ota Google Cloud -projektissa käyttöön **Vertex AI API** Google Cloud Consolessa: [https://console.cloud.google.com/apis/library/aiplatform.googleapis.com](https://console.cloud.google.com/apis/library/aiplatform.googleapis.com) *(huom: `aiplatform.googleapis.com` on API:n palvelunimi, ei selaimella avattava verkkosivu)*.
2. Varmista, että projektilla on laskutus aktiivisena ja käyttöoikeus malliin `veo-3.1-generate-001` valitulla alueella (oletus: `us-central1`).
3. Luo **Service Account** ([IAM & Admin → Service Accounts](https://console.cloud.google.com/iam-admin/serviceaccounts)) ja anna sille rooli:
   - `Vertex AI User` (`roles/aiplatform.user`)
   - *(Valinnainen, jos käytät GCS-tallennuspolkua `gs://...`)*: `Storage Object Admin` (`roles/storage.objectAdmin`) kohde-bucketille.
4. Lataa Service Accountin JSON-avaintiedosto ja sijoita se **web-juuren ulkopuolelle**:
   ```bash
   sudo mkdir -p /etc/i4ware-secrets
   sudo mv gcp-veo-sa.json /etc/i4ware-secrets/gcp-veo-sa.json
   sudo chown root:www-data /etc/i4ware-secrets/gcp-veo-sa.json
   sudo chmod 640 /etc/i4ware-secrets/gcp-veo-sa.json
   ```
5. Aseta polku vakiolla `I4WARE_AIVB_GCP_SA_JSON_PATH` tai **Asetukset**-sivulla. Lisäosa allekirjoittaa RS256 JWT:n puhtaalla PHP OpenSSL:llä (ei vaadi ulkoisia Composer-paketteja) ja käyttää Vertex AI:n dokumentoituja `:predictLongRunning`- ja `:fetchPredictOperation`-rajapintoja (`aspectRatio: "16:9"`, `resolution: "1080p"`, `durationSeconds: 8`, `generateAudio: true`).
6. Tarkista oikeudet ennen ensimmäistä maksullista generointia **Asetukset → Tarkista Veo / IAM -oikeudet (maksuton)** -painikkeella.

### Virheen 403 `Permission 'aiplatform.endpoints.predict' denied` korjaaminen

Jos Veo 3.1 -generointi palauttaa `403 Permission 'aiplatform.endpoints.predict' denied`:

1. Avaa Google Cloud Consolessa **IAM & Admin → IAM** kyseiselle projektille (esim. `https://console.cloud.google.com/iam-admin/iam?project=<PROJECT_ID>`).
2. Tarkista, että **Asetukset**-sivulla näkyvällä Service Accountilla (`client_email`) on projektissa rooli **`Vertex AI User` (`roles/aiplatform.user`)**.
3. Varmista, että **Google Cloud Project ID** vastaa Service Account JSON -tiedoston `project_id`-kenttää (kentän voi myös jättää tyhjäksi, jolloin lisäosa lukee `project_id`:n suoraan JSON-tiedostosta).
4. Varmista, että **Vertex AI API** (`aiplatform.googleapis.com`) ja **Billing** ovat käytössä samassa projektissa.
5. Voit halutessasi valita asetuksissa myös rajapinnan (`I4WARE_AIVB_VEO_PROVIDER`): `vertex_ai` (oletus), `auto` (Vertex AI → varalla Gemini Developer API) tai `gemini_api`.

---

## 5. YouTube Data API v3 ja OAuth 2.0

1. Ota Google Cloud -projektissa käyttöön **YouTube Data API v3**: [https://console.cloud.google.com/apis/library/youtube.googleapis.com](https://console.cloud.google.com/apis/library/youtube.googleapis.com).
2. Määritä **OAuth consent screen** ja lisää scope:
   - `https://www.googleapis.com/auth/youtube.upload`
3. Luo **OAuth 2.0 Client ID** ([APIs & Services → Credentials](https://console.cloud.google.com/apis/credentials), tyyppi: *Web application*).
4. Kopioi lisäosan **Asetukset**-sivulta näytettävä täsmällinen HTTPS-paluuosoite ja rekisteröi se Google Cloud Consolen *Authorized redirect URIs* -kenttään:
   ```text
   https://<sivustosi-domain>/wp-admin/admin-post.php?action=i4ware_aivb_youtube_oauth_callback
   ```
5. Tallenna Client ID ja Client Secret asetuksiin ja napsauta **Yhdistä YouTube-kanava**.

---

## 6. Tunnusten määrittäminen `wp-config.php`-vakioilla tai ympäristömuuttujilla

Suositeltu tapa tuotantopalvelimella on pitää kaikki salaisuudet pois Gitistä ja tietokannasta:

```php
// wp-config.php (ennen "That's all, stop editing!")
define( 'I4WARE_AIVB_GEMINI_API_KEY', 'AIza...' );
define( 'I4WARE_AIVB_GEMINI_MODEL', 'gemini-3.5-flash-lite' );

define( 'I4WARE_AIVB_VEO_PROVIDER', 'vertex_ai' ); // vertex_ai | auto | gemini_api
define( 'I4WARE_AIVB_GCP_PROJECT_ID', 'oma-gcp-projekti' );
define( 'I4WARE_AIVB_GCP_LOCATION', 'us-central1' );
define( 'I4WARE_AIVB_VEO_MODEL', 'veo-3.1-generate-001' );
define( 'I4WARE_AIVB_GCP_SA_JSON_PATH', '/etc/i4ware-secrets/gcp-veo-sa.json' );
// Valinnainen GCS-bucket (jos haluat tallentaa Veo-tulokset GCS:n kautta):
// define( 'I4WARE_AIVB_GCS_STORAGE_URI', 'gs://oma-bucket/veo/' );

define( 'I4WARE_AIVB_YOUTUBE_CLIENT_ID', '123456.apps.googleusercontent.com' );
define( 'I4WARE_AIVB_YOUTUBE_CLIENT_SECRET', 'GOCSPX-...' );
define( 'I4WARE_AIVB_YOUTUBE_DEFAULT_PRIVACY', 'private' );

define( 'I4WARE_AIVB_FFMPEG_BINARY', '/usr/bin/ffmpeg' );
define( 'I4WARE_AIVB_FFPROBE_BINARY', '/usr/bin/ffprobe' );
define( 'I4WARE_AIVB_STORAGE_DIR', '/var/lib/i4ware-aivb-private' );
```

Samat nimet toimivat myös ympäristömuuttujina (esim. PHP-FPM `env[...]` tai systemd). API-avaimet, OAuth-tokenit ja YouTuben jatkettavan latauksen session-URI:t salataan ja suodatetaan pois lokeista.

---

## 7. Taustatöiden ajastus Ubuntu-VPS:n cronissa

Lisäosa ajaa pitkät vaiheet taustalla yksi vaihe kerrallaan ja käyttää automaattisesti **Action Scheduleria**, jos se on sivustolla jo käytössä (esim. WooCommerce/WPForms), tai muuten **WordPress WP-Cronia**.

Suositus Ubuntu-VPS:lle: poista selaimen laukaisema WP-Cron käytöstä (`wp-config.php`):

```php
define( 'DISABLE_WP_CRON', true );
```

Lisää järjestelmän cron (`sudo crontab -u www-data -e`) ajamaan taustajono minuutin välein:

```cron
* * * * * /usr/bin/php /var/www/html/wp-cron.php >/dev/null 2>&1
```

Tai WP-CLI:llä:

```cron
* * * * * /usr/local/bin/wp cron event run --due-now --path=/var/www/html >/dev/null 2>&1
```

---

## 8. Simulaatio- / testitila ja testien ajo

Kytkemällä **Asetukset → Simulaatio- / testitila** päälle (tai `define( 'I4WARE_AIVB_SIMULATION_MODE', true );`) koko ketju toimii simuloiduilla API-vastauksilla ilman maksullista Gemini/Veo-käyttöä ja ilman oikeaa YouTube-latausta. Ylläpitonäkymässä näytetään tällöin pysyvä varoituspalkki ja merkintä testitilasta.

Komentorivin simulaatio- ja idempotenssitestin voi ajaa suoraan:

```bash
php tests/run-simulation-test.php
```
