# Application Composer - File Structure
_SOURCE: Tree of PHP Class Files_
# Tree of PHP Class Files
###  
```
└── src/
    └── classes/
        └── Application/
            └── Composer/
                └── BuildMessages.php
                └── CSSClassesGenerator.php
                └── ComposerScripts.php
                └── GeneratedFileWriter.php
                └── IconBuilder/
                    ├── AbstractLanguageRenderer.php
                    ├── IconBuilder.php
                    ├── IconDefinition.php
                    ├── IconsReader.php
                    ├── JSRenderer.php
                    ├── PHPRenderer.php
                └── KeywordGlossary/
                    ├── Events/
                    │   ├── BaseDecorateGlossaryListener.php
                    │   ├── DecorateGlossaryEvent.php
                    ├── GlossarySection.php
                    ├── GlossarySectionEntry.php
                    ├── KeywordEntry.php
                    ├── KeywordGlossaryBuilder.php
                    ├── KeywordGlossaryGenerator.php
                    ├── KeywordGlossaryRenderer.php
                    ├── KeywordParser.php
                └── ModulesOverview/
                    ├── ModuleContextFileFinder.php
                    ├── ModuleInfo.php
                    ├── ModuleInfoParser.php
                    ├── ModuleJsonExportGenerator.php
                    ├── ModulesOverviewGenerator.php
                    ├── ModulesOverviewRenderer.php
                    ├── ReadmeOverviewParser.php
                └── README.md
                └── RepositorySync/
                    ├── RepositoryDifference.php
                    ├── RepositorySync.php
                    ├── RepositorySyncException.php
                └── RequestCacheKeys/
                    ├── RequestCacheKeysGenerator.php
                    ├── RequestCachePropertyResolver.php
                └── module-context.yaml

```