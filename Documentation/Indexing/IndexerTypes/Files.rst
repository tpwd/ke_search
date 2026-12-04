.. include:: /Includes.rst.txt

.. _filesIndexer:

=====
Files
=====

.. contents::
   :depth: 1
   :local:

The files indexer allows you to index content of files from the file system.
Currently the indexer supports indexing of the following files: PDF, DOC, PPT,
XLS, DOCX, PPTX, XLSX.

.. note::
   Until version 1.2 only PDF and PPT files could be indexed.

There are two ways to index files:

* Use the page or content element indexer. It will automatically detect links to
  files and index those files.
* Use directory based file indexer. You can specify folder which should be indexed.
  You can either choose to use FAL (File Abstraction Layer), that will also index
  the metadata of files. Or you can decide not to use FAL. That will only index
  file contents and no file metadata.

An incremental indexer is available. It detects file content changes using the
file modification time and re-indexes changed files. For FAL files in the
dedicated file indexer, it also compares the metadata record timestamp with the
timestamp of the index record. Changed metadata fields and category tags are
refreshed while reusing the indexed file content, so text extraction is not
repeated.
Renaming a system category does not change the file metadata record. Run a full
indexing to refresh the category tags.

Since version 4.6.0 it is possible to exclude files from indexing by
deactivating the "Include in search" checkbox in the new "Search" tab of the
file metadata.

System requirements
===================

* For PDF indexing you will need to have the external tools "pdfinfo" and
  "pdftotext" installed (in Ubuntu Linux they come with the package "poppler-utils").
* For PPT indexing you will need to have the external tool "catppt" installed
  (in Ubuntu Linux it comes with the package "catdoc").

Please use the extension configuration to tell ke_search the file paths where to
find these tools.

Directory based file indexer
============================

You can specify the folders ke_search should index. Since the files are indexed
directly from the file system, there's no access check! Please make sure only
public content is in the folders you make searchable.

You can select a FAL storage from where you want to index files. If you do so,
FAL metadata will be indexed. Categories will be used to generate tags (like in
the pages and news indexer), this makes it possible to do faceting over files,
see also :ref:`systemcategories`.

Configuration of the file indexer
---------------------------------

* Set a title (only for internal use).
* Set the Record storage page of search data your search data folder.
* Set the type to `Files`.
* Select FAL storage or select `Don't use FAL`.
* Define one or more directories which contain your files to be indexed.
  If you selected a FAL storage, the directories must be subdirectories of the
  selected storage, e. g. :file:`my_directory`. If you selected `Don't use FAL`,
  you need to specify the folders including the storage path,
  e. g. :file:`fileadmin/my_directory`. Multiple directories can be entered
  comma-separated. If you want to index all files in the given storage, just enter
  a dot (".") in the field :guilabel:`Directories`.
* Enter the list of allowed file extensions. Only files with extensions the indexer
  supports will be indexed. If you use FAL indexing, you can also provide other
  filetypes, eg. JPG. From these files the metadata will be indexed.

The indexer will go recursively into the defined directories and index files in there.

FAL metadata will be indexed if you select a FAL storage. By default, the
standard fields title, description and alternative text are included in the
searchable content. Since ke_search 7.6.0, administrators can configure a
comma-separated whitelist of ``sys_file_metadata`` fields using the
:guilabel:`File metadata fields` option in the extension configuration. This
can include fields supplied by
EXT:filemetadata, such as keywords, caption, creator and copyright. Only scalar
metadata fields are indexed. Run a full indexing after changing this option to
update existing index records.

Tags will be generated from categories (like in the news and pages indexer),
see also :ref:`systemcategories`.

Content based file indexer
==========================

This indexer detects files while indexing pages and content elements and indexes
the files automatically. Supported content element types are `Text`, `Text with image`
and `Filelinks`.

Just create an indexer configuration of type "pages" or "content elements".
Indexing of files will take place automatically.

File types which should be indexed can be specified in the indexer configuration.
Leaving the field empty will have the effect that no files will be indexed.

Content restrictions from the linking content elements will be taken into account.

FAL metadata will be indexed (by default, title, description and alternative
text). The indexed fields can be configured in the extension configuration as
described above. Tags will be generated from categories (like in the news and
pages indexer), see also :ref:`systemcategories`.

Language handling
=================

When a file is linked to a content element or page, the language of that content
element or page is used to determine the language of the file. The file metadata
language is then indexed for that specific language. This means that if a file
is linked to a page in English, the file will be indexed with the English
metadata. If the file is linked to a content element in German, the
file will be indexed with the German metadata.

If the file is not linked to a content element or page (meaning the file is
indexed by a dedicated "Files" indexer and not linked from a content
element), ke_search tries to detect the language of the file by looking at the
file metadata. If no language is set in the file metadata, the
file is indexed for all langauges (value `-1`).
The file metadata of the default or "all" language is indexed
(language values `[0, -1]`, see `findByFileUid` in
`cms-core/Classes/Resource/Index/MetaDataRepository.php`).
