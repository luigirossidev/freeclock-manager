<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Firmware\CreateFirmware;
use App\Mcp\Tools\Firmware\GetFirmware;
use App\Mcp\Tools\Firmware\ListDeviceCodes;
use App\Mcp\Tools\Firmware\ListFirmware;
use App\Mcp\Tools\Firmware\SetFirmwareActive;
use App\Mcp\Tools\Firmware\SetFirmwareFile;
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
    - Un rilascio firmware ha nome, versione e note comuni, più un file .bin per ciascun device code (vedi list-device-codes;
      i nuovi device code si creano dal pannello admin).
    - create-firmware crea il rilascio in BOZZA, anche senza file: utile per scrivere le note prima di avere i .bin.
      set-firmware-file aggiunge o sostituisce il .bin di un device code, scaricandolo da un URL https.
    - Per ogni device code i dispositivi ricevono via OTA il rilascio PUBBLICATO con la versione più alta che ha un file per loro.
      set-firmware-active ha effetto immediato sui dispositivi (serve almeno un file): usalo solo su richiesta esplicita dell'utente.
      Anche set-firmware-file su un rilascio già pubblicato ha effetto immediato.
    - Non è possibile eliminare rilasci o file da qui: si fa dal pannello admin.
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
        SetFirmwareFile::class,
        SetFirmwareActive::class,
        ListDeviceCodes::class,
    ];
}
