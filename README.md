
### VidTiv local data

The dashboard uses a separate SQLite snapshot for VTV channels, videos, video
counts, and users; the application login continues to use its configured
database. Set `VTV_API_URL` in `.env`, ensure `pdo_sqlite` is enabled, and
create `storage/app/vtv.sqlite` (or set `VTV_STORE_DATABASE` to an existing
SQLite file). Initialize the snapshot schema with:

```shell
php artisan migrate --database=vtv_store --path=database/migrations/vtv
```

Use **Actualiser les données VTV** while signed in to refresh the snapshot.
An API failure leaves the previous snapshot unchanged. Table actions update
the VTV API: Suspendre uses `HOLD`, Activer `ACTIVE` (stored as `ACTIV` for
channels, which are limited to 5 characters), Supprimer `BAN`, and Archiver
`STORE`. Supprimer changes the state; it does not delete the record.

On the channel table, **Ajouter Chaîne Officiel** creates a channel owned by
`official-channel`. Its category and country lists are in `resources/data`.

On the video list, **Ajouter Vidéo** uploads a file to MXI, then creates its VTV
metadata with state `new`, for a channel owned by `official-channel`. The limit
is 100 MB or PHP's `upload_max_filesize` / `post_max_size` minus 1 MB, whichever
is lower.

**Modifier** under a video name changes its title and description: the VTV API is
updated first, then the local copy.

On the video list, **Regarder** plays the stream in a modal. Set `MXI_API_URL`
in `.env`; Laravel relays the HLS files because the streaming server sends no
CORS headers. Run `npm install` to get the `hls.js` player.
