# Stray Draft Guard

[English](README.md)

Un plugin WordPress che tiene lontani dalle pagine pubbliche i contenuti non pubblicati che condividono lo slug con un post pubblicato.

WordPress non rende unico lo slug di una bozza. Per un singolo post o pagina cercato tramite slug carica tutti i contenuti con quello slug e controlla lo stato solo del primo. Così, quando una bozza (o un post in attesa o programmato) ha lo stesso slug di un post pubblicato:

- la bozza compare sotto il post pubblicato, dopo i commenti, leggibile da chiunque;
- oppure, se la bozza ha una data più recente, chi visita riceve un 404 al posto del post pubblicato.

Una causa tipica è una copia Rewrite & Republish di Yoast Duplicate Post che ha preso lo slug dell'originale.

## Cosa fa

- Nelle viste singole toglie dai risultati i contenuti non pubblicati quando c'è un post pubblicato con lo stesso slug (`posts_results`, prima del controllo di WordPress sullo stato del primo post). Le anteprime restano come sono.
- Un controllo in Salute del sito elenca i contenuti non pubblicati che condividono lo slug con un post pubblicato.
- Nessuna impostazione, nessun dato salvato, nessuna modifica ai contenuti.

## Sviluppatori

Il filtro `stray_draft_guard_enabled` decide se una query va ripulita (vedi l'esempio nel [README in inglese](README.md#developers)).

## Installazione

Dalla pagina [releases](https://github.com/gioxx/wp-stray-draft-guard/releases) scarica `stray-draft-guard-<versione>.zip` e caricalo da **Plugin > Aggiungi nuovo > Carica plugin**. La correzione funziona appena il plugin è attivo; Strumenti > Salute del sito mostra se qualche contenuto è coinvolto.

Gli aggiornamenti da GitHub funzionano con [Git Updater](https://git-updater.com/).

## Requisiti

WordPress 5.2 o successivo, PHP 7.4 o successivo.

## Licenza

GPL-2.0-or-later. Vedi [LICENSE](LICENSE).

Altri plugin: [wordpress.gxware.org](https://wordpress.gxware.org/)
