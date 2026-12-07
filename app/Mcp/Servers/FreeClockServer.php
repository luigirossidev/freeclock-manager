<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Firmware\CreateFirmware;
use App\Mcp\Tools\Firmware\GetFirmware;
use App\Mcp\Tools\Firmware\ListFirmware;
use App\Mcp\Tools\Firmware\SetFirmwareActive;
use App\Mcp\Tools\Firmware\UpdateFirmware;
use App\Mcp\Tools\News\CreateNews;
use App\Mcp\Tools\News\GetNews;
use App\Mcp\Tools\News\ListNews;
use App\Mcp\Tools\News\PublishNews;
use App\Mcp\Tools\News\UnpublishNews;
use App\Mcp\Tools\News\UpdateNews;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('FreeClock Manager')]
#[Version('1.0.0')]
#[Instructions(<<<'MD'
    Gestisce l'archivio firmware dei dispositivi FreeClock (aggiornamenti OTA) e le news dell'app mobile.

    News:
    - Ogni news creata è una BOZZA. Pubblicala con publish-news solo quando l'utente lo chiede, subito o programmata (published_at futuro).
    - unpublish-news la riporta in bozza. Non è possibile eliminare news da qui: si fa dal pannello admin.
    - Titolo e contenuto sono traducibili (it, en, es); l'italiano è obbligatorio. Scrivi in italiano salvo diversa richiesta.
      Se mancano altre lingue, le app ricevono l'italiano.
    - Il contenuto si passa in Markdown; viene salvato come HTML. L'immagine di copertina si passa come URL https.

    Firmware:
    - create-firmware scarica il .bin da un URL https e lo crea NON pubblicato.
    - I dispositivi con un certo device_code ricevono via OTA la versione ATTIVA più alta: set-firmware-active ha effetto
      immediato sui dispositivi, usalo solo su richiesta esplicita dell'utente.
    - Non è possibile eliminare firmware da qui: si fa dal pannello admin.
    MD)]
class FreeClockServer extends Server
{
    protected array $tools = [
        ListNews::class,
        GetNews::class,
        CreateNews::class,
        UpdateNews::class,
        PublishNews::class,
        UnpublishNews::class,
        ListFirmware::class,
        GetFirmware::class,
        CreateFirmware::class,
        UpdateFirmware::class,
        SetFirmwareActive::class,
    ];
}
