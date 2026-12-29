# Changelog

## [9.9.0](https://github.com/dvsa/vol-app/compare/v9.8.1...v9.9.0) (2026-12-29)


### Features

* 7769 data refresh - line breaks ([#1958](https://github.com/dvsa/vol-app/issues/1958)) ([eac0cc5](https://github.com/dvsa/vol-app/commit/eac0cc5fe008b28c6c8bb488cd03a5a77c3c63e9))
* 7780 slack alerting for prod ([#1969](https://github.com/dvsa/vol-app/issues/1969)) ([d603d89](https://github.com/dvsa/vol-app/commit/d603d893f0ac1464d11ba64766a2577848182844))
* add new data refresh workflow ([#1954](https://github.com/dvsa/vol-app/issues/1954)) ([d10509a](https://github.com/dvsa/vol-app/commit/d10509a94875e399cbb515065516d363ac833764))
* added env refresh job ([#1992](https://github.com/dvsa/vol-app/issues/1992)) ([accba29](https://github.com/dvsa/vol-app/commit/accba29341cac040fe7b1b76b4bfe3ce540318ce))
* companies house journey improvements VOL-7857 ([c594f95](https://github.com/dvsa/vol-app/commit/c594f950144d5f3d616dbf8d6b9370c5fcf60c8a))
* companies house journey improvements VOL-7857 ([647bfd6](https://github.com/dvsa/vol-app/commit/647bfd60f43d802a27434f095f6bbb4b58532f7d))
* **docker:** add the AWS Emulator to the local stack, with telemetry off VOL-7807 ([#1934](https://github.com/dvsa/vol-app/issues/1934)) ([2971bd4](https://github.com/dvsa/vol-app/commit/2971bd4f297ae69450fc3431e8dad9b4f4561b0e))
* gate IDP on the idp toggle and GuardDuty scan, deploy to int ([#1957](https://github.com/dvsa/vol-app/issues/1957)) ([497d325](https://github.com/dvsa/vol-app/commit/497d325e07960930c2efe96b885196a895dfeb08))
* import people from Companies House VOL-7127 ([#1964](https://github.com/dvsa/vol-app/issues/1964)) ([9bd127e](https://github.com/dvsa/vol-app/commit/9bd127e07989ce2f62a61034647144270fa141da))
* remove creation of inr nysiis queue job ([#1975](https://github.com/dvsa/vol-app/issues/1975)) ([fc609c3](https://github.com/dvsa/vol-app/commit/fc609c3a194254366c3ca01949c8b6057042ae97))
* show licence number at the top of Notify emails VOL-7731 ([#1947](https://github.com/dvsa/vol-app/issues/1947)) ([f64ec02](https://github.com/dvsa/vol-app/commit/f64ec02d7807fcc795c692e9df0aaba356bde64c))
* vol 7061 amend minutes clock for suspension, revocation and curtail ([#1959](https://github.com/dvsa/vol-app/issues/1959)) ([e2f975a](https://github.com/dvsa/vol-app/commit/e2f975ad1d06aa58c2dd27d17b1e5b097a3ca09a))
* vol 7760 google tag manager tracking ([#1949](https://github.com/dvsa/vol-app/issues/1949)) ([a8b9c6f](https://github.com/dvsa/vol-app/commit/a8b9c6ffa069869f663ac80040f4f13caec86916))
* vol-7275 add Long Text content management ([c57d442](https://github.com/dvsa/vol-app/commit/c57d442940ef35427a5d2f7ccefa83fd12bcae32))


### Bug Fixes

* **api:** rebuild the translation cache after the save commits (vol-7275) ([d980d04](https://github.com/dvsa/vol-app/commit/d980d04d373bed706a78eafb93c3514c9192bd1a))
* **api:** reject blank long text saves and purify the editor source (vol-7275) ([4e05541](https://github.com/dvsa/vol-app/commit/4e055410a4685ef517573149a31676fbbc4635d4))
* build the documentation site with docmd instead of Docusaurus VOL-7808 ([#1935](https://github.com/dvsa/vol-app/issues/1935)) ([1b758cd](https://github.com/dvsa/vol-app/commit/1b758cda0046a240bbe73b795db2c41cd439db48))
* **cdn:** keep the modal open on escape inside an editor (vol-7275) ([8bda840](https://github.com/dvsa/vol-app/commit/8bda8403e811704853871e8ce3f9074eebaa28d5))
* improve IDP review guidance ([#1985](https://github.com/dvsa/vol-app/issues/1985)) ([7366b33](https://github.com/dvsa/vol-app/commit/7366b33b0e6537ccc0fc30552b396b7ea4f16812))
* **internal:** keep unsaved wording on convert and on a rejected save (vol-7275) ([0f0242b](https://github.com/dvsa/vol-app/commit/0f0242bef9496fc4a82fe85a69e9491577a71c6c))
* **internal:** show long text wording without markup on its details page (vol-7275) ([a50f251](https://github.com/dvsa/vol-app/commit/a50f2519bcadc92d7a9155b64e8c0de5d613650c))
* keep "at" in date-time select fields after laminas-form 3.24 VOL-6996 ([#1982](https://github.com/dvsa/vol-app/issues/1982)) ([03bd031](https://github.com/dvsa/vol-app/commit/03bd0318f944fe1a5d9ee57d28040d0ad99ea93a))
* keep consultant on the account page when the username is taken VOL-5970 ([#1962](https://github.com/dvsa/vol-app/issues/1962)) ([aff6ff3](https://github.com/dvsa/vol-app/commit/aff6ff37048b146e78dda27610d8914fd1649aca))
* lock tf providers ([#1972](https://github.com/dvsa/vol-app/issues/1972)) ([f7d39d9](https://github.com/dvsa/vol-app/commit/f7d39d9f8e4969c312663b9ff432c221221c44e3))
* only flatten client save errors (vol-7275) ([ea9f839](https://github.com/dvsa/vol-app/commit/ea9f8390e55435ebfbe9af2a5cb1569104d4ab47))
* redirect tasks for a deleted bus registration VOL-7811 ([#1967](https://github.com/dvsa/vol-app/issues/1967)) ([0fb4486](https://github.com/dvsa/vol-app/commit/0fb44868cd728a8692455e198f393341d5467742))
* remove redundant null check flagged by phpstan 2.4.1 ([c270540](https://github.com/dvsa/vol-app/commit/c27054002f42c60cfe522c7fa7ace69c610904bf))
* remove redundant null check flagged by phpstan 2.4.1 ([73df1ea](https://github.com/dvsa/vol-app/commit/73df1eab333630d3c04ccb02075a1da6ec8de129))
* reset permit handler state for each call to stop duplicate permit print jobs ([#1970](https://github.com/dvsa/vol-app/issues/1970)) ([d7e115a](https://github.com/dvsa/vol-app/commit/d7e115af3505de2eb751a8f11e8fe175702a2702))
* show nested save errors and run the node tests in ci (vol-7275) ([51caeba](https://github.com/dvsa/vol-app/commit/51caeba3d1ab0a49431e44fc284c1947b1c16e63))
* **transfer:** treat a blank translation format as not sent (vol-7275) ([4a79f5a](https://github.com/dvsa/vol-app/commit/4a79f5abbe2c47997329b56bfdc14c153d4cf014))
* txc nonprod env split ([#1961](https://github.com/dvsa/vol-app/issues/1961)) ([7d2c107](https://github.com/dvsa/vol-app/commit/7d2c10741ddd7c283393964813216af80eeba16b))
* upgrade @docmd/core from 0.10.1 to 0.10.2 ([23f200c](https://github.com/dvsa/vol-app/commit/23f200cf086b98e9e8d3ed295c63d8eab06e94cc))
* upgrade @editorjs/paragraph from 2.11.7 to 2.11.8 ([59d97f6](https://github.com/dvsa/vol-app/commit/59d97f68b83cf7722c787a89dd3a7e711477d1b6))
* upgrade jquery from 4.0.0 to 4.1.0 ([26ec799](https://github.com/dvsa/vol-app/commit/26ec799bbad001334ed7531b9d974cd4d116be8f))
* upgrade jquery from 4.0.0 to 4.1.0 ([7f13342](https://github.com/dvsa/vol-app/commit/7f133425e2f9de0191248812c2da557e32fb8681))
* upgrade jquery from 4.0.0 to 4.1.0 ([9024c5f](https://github.com/dvsa/vol-app/commit/9024c5f89ba56ef563a39d19132e6054075cbb49))
* upgrade jquery from 4.0.0 to 4.1.0 ([b160808](https://github.com/dvsa/vol-app/commit/b1608086ab2b0c1018434022406b480c72637c1c))
* upgrade jquery from 4.0.0 to 4.1.0 ([818c2ec](https://github.com/dvsa/vol-app/commit/818c2ec16e44c45419d1139670b62acd44b33806))
* upgrade jquery from 4.0.0 to 4.1.0 ([5099dbf](https://github.com/dvsa/vol-app/commit/5099dbfa1c22fe59dc19b3f663f0c5b740ef593b))
* upgrade jquery from 4.0.0 to 4.1.0 ([ad6f087](https://github.com/dvsa/vol-app/commit/ad6f087c6a21bbc8628fa7ebfe9af1cec5ab8757))
* upgrade jquery from 4.0.0 to 4.1.0 ([d5203c6](https://github.com/dvsa/vol-app/commit/d5203c61fa598cf49a0f99109bbfd05edc46915a))
* upgrade jquery from 4.0.0 to 4.1.0 ([0149086](https://github.com/dvsa/vol-app/commit/0149086a8c64b8fd751d099bb4255f4a979d7b8f))
* vol 6630 operating centre list export bug ([#1938](https://github.com/dvsa/vol-app/issues/1938)) ([bca31af](https://github.com/dvsa/vol-app/commit/bca31af2da1d60e06646fcb8cad4bbae54458394))
* vol 7810 existing user error bug and API 400 error flashmessenger bug ([#1953](https://github.com/dvsa/vol-app/issues/1953)) ([8bbf849](https://github.com/dvsa/vol-app/commit/8bbf8495735d388c14a3ebd1290cc60a1e032b33))

## [9.8.1](https://github.com/dvsa/vol-app/compare/v9.8.0...v9.8.1) (2026-11-26)


### Miscellaneous Chores

* release 9.8.1 ([ca1627d](https://github.com/dvsa/vol-app/commit/ca1627d776393d08d456fd0c834750f199706e15))

## [9.8.0](https://github.com/dvsa/vol-app/compare/v9.7.0...v9.8.0) (2026-11-25)


### Features

* admin page to manage message categories VOL-6409 ([#1936](https://github.com/dvsa/vol-app/issues/1936)) ([f87d600](https://github.com/dvsa/vol-app/commit/f87d600fb8c7fd48eba8717bc9a74cf986640b86))
* caseworkers can attach documents to messages VOL-7224 ([#1927](https://github.com/dvsa/vol-app/issues/1927)) ([0aed2c4](https://github.com/dvsa/vol-app/commit/0aed2c48d8b4261c245f2d455069b1ddac1e5c01))
* financial assessment change pass to fail ([#1867](https://github.com/dvsa/vol-app/issues/1867)) ([3250cc3](https://github.com/dvsa/vol-app/commit/3250cc34f962460fa612f79bb631946f9546d34b))
* grace period type, finance or transport manager VOL-7767 ([#1926](https://github.com/dvsa/vol-app/issues/1926)) ([df9e0a7](https://github.com/dvsa/vol-app/commit/df9e0a75456294ac48de3719efc8ab7ea189fa27))
* local mock for GOV.UK One Login and address lookup ([#1931](https://github.com/dvsa/vol-app/issues/1931)) ([68cef41](https://github.com/dvsa/vol-app/commit/68cef412ce80f6c5867042be7bc7e98db1fa9c6b))
* vol 7322 financial assessment change fail to pass ([#1840](https://github.com/dvsa/vol-app/issues/1840)) ([ae35ee0](https://github.com/dvsa/vol-app/commit/ae35ee089886b7b27246e6cfe5ee5931653c6eb5))


### Bug Fixes

* add slack alerting for ni compliance ([#1932](https://github.com/dvsa/vol-app/issues/1932)) ([367590e](https://github.com/dvsa/vol-app/commit/367590e6021d097d9bc2bdc82162565baa165f7b))
* hide documents from cancelled draft applications (vol-7730) ([#1917](https://github.com/dvsa/vol-app/issues/1917)) ([4f4116f](https://github.com/dvsa/vol-app/commit/4f4116fa52e911e65a3e887936a7279b9d61d8a1))
* hide unsubmitted application documents on every docs tab (vol-7729) ([#1916](https://github.com/dvsa/vol-app/issues/1916)) ([d9c90c4](https://github.com/dvsa/vol-app/commit/d9c90c4c4b9d6669fb79f0b116ce830fe1feec6d))
* let uploads over 1 MB through the local Docker proxy, and upgrade it from nginx-proxy 1.5 to 1.11.6 - VOL-7777 ([#1921](https://github.com/dvsa/vol-app/issues/1921)) ([cc81cc2](https://github.com/dvsa/vol-app/commit/cc81cc235473a1f6dacbbd47ee92f114bf92aea9))

## [9.7.0](https://github.com/dvsa/vol-app/compare/v9.6.0...v9.7.0) (2026-11-17)


### Features

* sync the Doctrine encryption key into local config so digital signatures work locally ([#1919](https://github.com/dvsa/vol-app/issues/1919)) ([0315dd2](https://github.com/dvsa/vol-app/commit/0315dd286f1d27a5314e8a4bb5e78f9b1123652a))


### Bug Fixes

* adding a fee from payment processing errors after the fee is created ([3bde01c](https://github.com/dvsa/vol-app/commit/3bde01c02fced29b0eb95a38dff30cea9366992b))
* disc printing errors when its form arrives empty ([cda7eb1](https://github.com/dvsa/vol-app/commit/cda7eb1c8dd58aef0afaab4780377de22cbb2683))
* fee and disc printing pages erroring after the flash messenger refactor ([fb469b6](https://github.com/dvsa/vol-app/commit/fb469b689804fc2cba2cc7859f7f62b5adf910fe))
* paying a permit application fee by card on selfserve errors before the payment page ([6420d6a](https://github.com/dvsa/vol-app/commit/6420d6a7c195d00e7f7b66456cec7099e1f722af))

## [9.6.0](https://github.com/dvsa/vol-app/compare/v9.5.4...v9.6.0) (2026-11-16)


### Features

* add ability to specify nullable generated type ([3fdd1fe](https://github.com/dvsa/vol-app/commit/3fdd1fe7a357837058683b4011e20723efcdd1e0))
* add db refresh ([#1884](https://github.com/dvsa/vol-app/issues/1884)) ([f211a85](https://github.com/dvsa/vol-app/commit/f211a853f877408afb94f44c9673476670677be2))
* add enums to inexpressible on schema drift ([b5ca6aa](https://github.com/dvsa/vol-app/commit/b5ca6aa880babc7f726d4dfe38ff9094bea96cde))
* change issues on a generated letter VOL-7734 ([#1888](https://github.com/dvsa/vol-app/issues/1888)) ([b94310b](https://github.com/dvsa/vol-app/commit/b94310be1d5642025d9b141005463df3fe6e7afe))
* create a task to check for a response when a first or final letter is sent VOL-7714 ([43ef292](https://github.com/dvsa/vol-app/commit/43ef29282bb62a3d721a2734dab9a378f0a377bc))
* create a task to check for a response when a first or final letter is sent VOL-7714 ([e84156b](https://github.com/dvsa/vol-app/commit/e84156b141d7b6f8dc00f875b60b099ced852694))
* edit page follows the letter order, to-dos under their issue VOL-7737 ([3e25935](https://github.com/dvsa/vol-app/commit/3e2593507dbff10839e32bf25732fde78f4e4d36))
* **internal:** hide selected tab status and show latest tab date when deselected ([#1903](https://github.com/dvsa/vol-app/issues/1903)) ([c234c68](https://github.com/dvsa/vol-app/commit/c234c68116ccfc1681be50077aa50e1b9d73edb3))
* letters caseworker feedback, side menu order, save all and start from a sent letter ([8d6b06c](https://github.com/dvsa/vol-app/commit/8d6b06c2ac1b2648612ae44cc14f7af1da1147e7))
* letters caseworker feedback, side menu order, save all and start from a sent letter ([3ebb40c](https://github.com/dvsa/vol-app/commit/3ebb40cc730b91f40cb1e3c75f0b9981dd64658c))
* other issues and custom to-dos on letters VOL-7735 ([#1907](https://github.com/dvsa/vol-app/issues/1907)) ([ecb1d5e](https://github.com/dvsa/vol-app/commit/ecb1d5e70426a34176c351c139a18e07d959f99c))
* record Notify delivery status callbacks on notify_message VOL-7721 ([#1910](https://github.com/dvsa/vol-app/issues/1910)) ([7c880ef](https://github.com/dvsa/vol-app/commit/7c880ef5ead0637668c04ae15bf0b287d66fe72f))
* reduce the default ticked bus registration VOL-7250 ([#1857](https://github.com/dvsa/vol-app/issues/1857)) ([8ac0ace](https://github.com/dvsa/vol-app/commit/8ac0ace316163b4fe2e36a1fe4fbc8918c905946))
* select all sections on the letter preview page VOL-7736 ([2eade34](https://github.com/dvsa/vol-app/commit/2eade3463f53fe51ab9efd8d5902279045e94639))
* select all sections on the letter preview page VOL-7736 ([1d48c64](https://github.com/dvsa/vol-app/commit/1d48c64ff92397b2895d36727f58a3ef9383536f))
* selfserve accessibility fixes, with the GOV.UK Frontend 6 language navigation and feedback components VOL-7191 ([#1855](https://github.com/dvsa/vol-app/issues/1855)) ([f43d7f7](https://github.com/dvsa/vol-app/commit/f43d7f74ec814c2fa54a00e0a974bfdde5c5387b))
* show each issue's to-dos straight after it in the letter VOL-7737 ([dba2f97](https://github.com/dvsa/vol-app/commit/dba2f974ff650b9eee3dc049cff2bd54942b6b2b))
* show each issue's to-dos straight after it VOL-7737 ([cfb28d6](https://github.com/dvsa/vol-app/commit/cfb28d646b50c9dbebfffbf263417cbc1ac00920))
* show the licence number in the shared emails VOL-7557 ([#1870](https://github.com/dvsa/vol-app/issues/1870)) ([95781ac](https://github.com/dvsa/vol-app/commit/95781ac3949ddc60efcb1ee9660a699f4cf1cee3))
* speed up the local Docker environment by around 15x VOL-7763 ([#1897](https://github.com/dvsa/vol-app/issues/1897)) ([cf2f511](https://github.com/dvsa/vol-app/commit/cf2f5116ca5b0dcc72126994c641065ac6ea6c1f))
* starting from a sent letter copies the wording changed on its issues ([25cb136](https://github.com/dvsa/vol-app/commit/25cb136c484e5fc02c84d2c6273a35381a4018ed))
* text operators when we send them a letter, via GOV.UK Notify VOL-7542 ([#1895](https://github.com/dvsa/vol-app/issues/1895)) ([15c803b](https://github.com/dvsa/vol-app/commit/15c803bda80f2905de7732f47721168f30f36caa))
* update data gov uk export schedule to weekly ([#1911](https://github.com/dvsa/vol-app/issues/1911)) ([54496ef](https://github.com/dvsa/vol-app/commit/54496ef3a9faf68ef55fd485555dc418dc7d3202))
* vol 7321 financial evidence assessment tab content ([#1858](https://github.com/dvsa/vol-app/issues/1858)) ([7a8725c](https://github.com/dvsa/vol-app/commit/7a8725c875bd4b433f00486b7b0fb9c1613271d2))


### Bug Fixes

* add missing override ([a0f0460](https://github.com/dvsa/vol-app/commit/a0f04601a780e0de30ca6d0c018f8cce2e01894a))
* add missing override ([f5b42e4](https://github.com/dvsa/vol-app/commit/f5b42e487ff6d2f2367503b29e4ba7d67f1b6703))
* add required method to interface ([a5e3873](https://github.com/dvsa/vol-app/commit/a5e3873b55d9755958c302309ebb4ced85f20cfe))
* allow external users to delete post submission docs ([c451ae0](https://github.com/dvsa/vol-app/commit/c451ae0e887fac1dc88ee83d557bd07848643c18))
* allow external users to delete post submission docs ([7554bd1](https://github.com/dvsa/vol-app/commit/7554bd1072bdfff87451d32a2efa9e23533baa29))
* CI fixes - remaining silences ([#1904](https://github.com/dvsa/vol-app/issues/1904)) ([0644df3](https://github.com/dvsa/vol-app/commit/0644df3b7f66d5077e9d8a0005d9da9892d4081a))
* count an editor that can't be read as unsaved, and read one editor per save ([0d4aaf0](https://github.com/dvsa/vol-app/commit/0d4aaf09811446a4e8d3aef66f834a7ec739ef23))
* **docker:** make printpit build from scratch again, and upgrade it to the latest FileBrowser and Alpine - VOL-7765 ([#1899](https://github.com/dvsa/vol-app/issues/1899)) ([f9bed29](https://github.com/dvsa/vol-app/commit/f9bed295ff6152ab049d93aad838755839d70798))
* docs snyk vulnerabilities ([#1868](https://github.com/dvsa/vol-app/issues/1868)) ([36fca87](https://github.com/dvsa/vol-app/commit/36fca87f3c5c214b7c25174325d2f26d073c8aff))
* docs snyk vulnerabilities in open, flat and minimatch ([#1892](https://github.com/dvsa/vol-app/issues/1892)) ([f976858](https://github.com/dvsa/vol-app/commit/f97685860bc4f5d1ba795f985a908586ebc3ec7c))
* edit page section names are top-level headings VOL-7737 ([f334cb7](https://github.com/dvsa/vol-app/commit/f334cb7b79457f05d06c69873d82cddcac471fd6))
* fix logic and update snapshot ([3168db5](https://github.com/dvsa/vol-app/commit/3168db5a86e5dde80d73efaf266c151e12ea5b41))
* fix phpcs error ([fd06c72](https://github.com/dvsa/vol-app/commit/fd06c729a835e5684339d92e80177958ec1b9a8a))
* fix typo in comment about string mapping ([677ca57](https://github.com/dvsa/vol-app/commit/677ca5714b9ac1f170371e8f53641b24ab1843ea))
* fixed rendering of table using govuk styling ([#1848](https://github.com/dvsa/vol-app/issues/1848)) ([ed41a92](https://github.com/dvsa/vol-app/commit/ed41a92f04644c4c062526023d8facd0dec2f8ad))
* hide docs for unsubmitted applications on licence docs tab vol-5856 ([2eaa3ea](https://github.com/dvsa/vol-app/commit/2eaa3eae4157a040fb2b47b4ab12be1971a2097c))
* hide the financial evidence video on internal ([#1872](https://github.com/dvsa/vol-app/issues/1872)) ([678977b](https://github.com/dvsa/vol-app/commit/678977b40d7f226de7bb7d966a55cdab20340cef))
* hide unsubmitted application docs on licence docs tab ([01f916f](https://github.com/dvsa/vol-app/commit/01f916fa9f3d292de60ff654d5f377ffab4f367c))
* letter lists each group's issues then its to-dos, shared ones after the last issue VOL-7737 ([#1918](https://github.com/dvsa/vol-app/issues/1918)) ([a510f35](https://github.com/dvsa/vol-app/commit/a510f3510a41181e5c741219c02d66f72bfd5927))
* log a fingerprint of the session, and never start one to log it ([#1891](https://github.com/dvsa/vol-app/issues/1891)) ([331c9a8](https://github.com/dvsa/vol-app/commit/331c9a8fc2db54a41717c28e6cf12241d186f5e9))
* nest edit page to-do headings under their issue VOL-7737 ([c817ada](https://github.com/dvsa/vol-app/commit/c817adaba0d3c927eac795216d62e409eb5a6773))
* new letter dialog security token, error messages and send form loading VOL-7714 ([5f75bc3](https://github.com/dvsa/vol-app/commit/5f75bc32993c7c28499079c1dfebda2d9569c5f3))
* place to-dos by the order the letter prints its issues VOL-7737 ([82c8b76](https://github.com/dvsa/vol-app/commit/82c8b76541e9de42ba87ada4a90639ee7df58a53))
* re-implement getAnalysis method in Document class ([a192afc](https://github.com/dvsa/vol-app/commit/a192afc9abf850c6e904fb57e2d7d8baa5b3eb9a))
* regenerate drifted entities ([f365c57](https://github.com/dvsa/vol-app/commit/f365c576ea5653e1ecac34bf4d6a29619fc604b8))
* remove duplicate relationship and methods ([ffae22b](https://github.com/dvsa/vol-app/commit/ffae22b08830e0b3ae70629d5ffe8b2c5de56650))
* return type in the doc comment of the generate command's new getter ([21a2191](https://github.com/dvsa/vol-app/commit/21a2191d2161dce28821c73995626e99eb1595c2))
* save all saves edits made during a save and reports editors it can't read ([5c89e19](https://github.com/dvsa/vol-app/commit/5c89e19b86acf269eb9cd9938e172c710fdb3993))
* stop the shared query helper joining the same relation twice ([#1890](https://github.com/dvsa/vol-app/issues/1890)) ([e5eefb6](https://github.com/dvsa/vol-app/commit/e5eefb6806b16913ad02d8cfe0621ab133bfd1bc))
* **terraform:** name the psv surrender batch command in full and drop the dead system-parameter job ([#1893](https://github.com/dvsa/vol-app/issues/1893)) ([75db755](https://github.com/dvsa/vol-app/commit/75db755eb39e6475dcc10f832592f9720377ebf3))
* update composer hashes ([6d71ac4](https://github.com/dvsa/vol-app/commit/6d71ac47f073c609b63c8daac5ee8783d75bdcb9))
* update document analysis entity config ([8f9c5b8](https://github.com/dvsa/vol-app/commit/8f9c5b861a2c4a20388e0c6833ab9b4c4065f306))
* update qs package ([9429f8c](https://github.com/dvsa/vol-app/commit/9429f8c857cbd056e4e4ebb0603599529e3337b2))
* update qs package ([6cc7fe8](https://github.com/dvsa/vol-app/commit/6cc7fe8927b41252d1b259d583d3306a362567f9))
* upgrade @editorjs/editorjs from 2.31.0 to 2.31.7 ([#1912](https://github.com/dvsa/vol-app/issues/1912)) ([5c54344](https://github.com/dvsa/vol-app/commit/5c543445c779de0bca3fcebf25cb194169293722))
* upgrade @editorjs/header from 2.8.8 to 2.8.9 ([#1913](https://github.com/dvsa/vol-app/issues/1913)) ([7b8b387](https://github.com/dvsa/vol-app/commit/7b8b38705cbde7f819400854fad78f9dc20420cb))


### Performance Improvements

* work out to-do placement once per letter VOL-7737 ([c53f9fd](https://github.com/dvsa/vol-app/commit/c53f9fd32d347ad682bc514b0b1976dd176ae1d3))

## [9.5.4](https://github.com/dvsa/vol-app/compare/v9.5.3...v9.5.4) (2026-10-21)


### Bug Fixes

* build app images on the PHP 8.4.27 base images ([2f24326](https://github.com/dvsa/vol-app/commit/2f243268dad84a586ad22c41bbb0e77aa0e9d8a9))
* build app images on the PHP 8.4.27 base images ([fa3be0a](https://github.com/dvsa/vol-app/commit/fa3be0ac0bb925ce764be07d7596d1aff292d0c8))

## [9.5.3](https://github.com/dvsa/vol-app/compare/v9.5.2...v9.5.3) (2026-10-21)


### Miscellaneous Chores

* release 9.5.3 ([19a19cb](https://github.com/dvsa/vol-app/commit/19a19cb7be064b949dd2d377317f63f965e37046))

## [9.5.2](https://github.com/dvsa/vol-app/compare/v9.5.1...v9.5.2) (2026-10-19)


### Miscellaneous Chores

* release letters data seed ([#1853](https://github.com/dvsa/vol-app/issues/1853)) ([2f7ae2b](https://github.com/dvsa/vol-app/commit/2f7ae2b156807fec81861611eaf057394468c78d))

## [9.5.1](https://github.com/dvsa/vol-app/compare/v9.5.0...v9.5.1) (2026-10-16)


### Miscellaneous Chores

* re-release after int batch test failure ([#1849](https://github.com/dvsa/vol-app/issues/1849)) ([2560ab1](https://github.com/dvsa/vol-app/commit/2560ab18191720f887548437ba9ba6de0373f525))

## [9.5.0](https://github.com/dvsa/vol-app/compare/v9.4.0...v9.5.0) (2026-10-15)


### Features

* add steps to npm run refresh that update the DTO and form test snapshots ([#1841](https://github.com/dvsa/vol-app/issues/1841)) ([00debcb](https://github.com/dvsa/vol-app/commit/00debcbb4623abe8ce333160873ecba440a3f7eb))
* add video to Financial evidence page (VOL-7458) ([#1838](https://github.com/dvsa/vol-app/issues/1838)) ([a163c1e](https://github.com/dvsa/vol-app/commit/a163c1e4b497902bc41ea4c8f038c5d090ba46c1))
* added video to Transport Managers page (VOL-7459) ([#1832](https://github.com/dvsa/vol-app/issues/1832)) ([77735d5](https://github.com/dvsa/vol-app/commit/77735d535a97735d5a6ef78c90122bfa42c699dd))
* **api:** validate EBSR submissions against TransXChange 2.5.2, falling back to 2.5 VOL-7152 ([#1830](https://github.com/dvsa/vol-app/issues/1830)) ([87f03fa](https://github.com/dvsa/vol-app/commit/87f03fa7fb47b7ed9ddd6cfc10643d02933442e0))
* clear cache ability from internal app VOL-7099 ([#1692](https://github.com/dvsa/vol-app/issues/1692)) ([e8da4d0](https://github.com/dvsa/vol-app/commit/e8da4d02a9fee73621cac3ecb5c79cdf82470f19))
* update anondb permissions ([#1822](https://github.com/dvsa/vol-app/issues/1822)) ([701e5b6](https://github.com/dvsa/vol-app/commit/701e5b6ac79e0bdd5f6b0ca6a8c38c0f2486ef72))
* vol 7319 financial evidence assessment page ([#1793](https://github.com/dvsa/vol-app/issues/1793)) ([9a5436e](https://github.com/dvsa/vol-app/commit/9a5436e08b7ca15bb557d373244d1df23beb691f))


### Bug Fixes

* 7589 CI security fixes 1 ([#1812](https://github.com/dvsa/vol-app/issues/1812)) ([07b7184](https://github.com/dvsa/vol-app/commit/07b7184022548c9dbeb6f91bd880202b2bbbbb95))
* 7589 various CI security fixes ([#1817](https://github.com/dvsa/vol-app/issues/1817)) ([bb9583d](https://github.com/dvsa/vol-app/commit/bb9583d396019373ef4e77eb3da06ae5d0ad5dd8))
* **api:** bind repository helpers to the correct query (vol-7599) ([#1807](https://github.com/dvsa/vol-app/issues/1807)) ([bf6e977](https://github.com/dvsa/vol-app/commit/bf6e9770c08490d33154754ef98331150680726f))
* **api:** correct ebsr submission status filter ([#1799](https://github.com/dvsa/vol-app/issues/1799)) ([c90ccb1](https://github.com/dvsa/vol-app/commit/c90ccb196867c9c8a3fd3158f347230c3fb6d263))
* **api:** cover unspecified date exclusion , ([#1826](https://github.com/dvsa/vol-app/issues/1826)) ([d793370](https://github.com/dvsa/vol-app/commit/d7933704964e20e621cd778e264564e6fdff067f))
* **api:** hide unspecified vehicles on the continuation summary VOL-1908 ([#1833](https://github.com/dvsa/vol-app/issues/1833)) ([678a372](https://github.com/dvsa/vol-app/commit/678a37279d571f0ef293a770d89f068174c9a971))
* **api:** insolvency letters are no longer printed again for every licence processed later in the same Companies House run VOL-7664 ([#1842](https://github.com/dvsa/vol-app/issues/1842)) ([a09c502](https://github.com/dvsa/vol-app/commit/a09c502a7961806d8edc2433dd2913e3450ef738))
* **api:** preserve combined transport manager licence filters (vol-7600) ([#1805](https://github.com/dvsa/vol-app/issues/1805)) ([1169bde](https://github.com/dvsa/vol-app/commit/1169bde80a10367de75f8602c4facb5c726fce42))
* bump qs to 6.16.1 in the documentation site lockfile to clear SNYK-JS-QS-20943482 ([#1845](https://github.com/dvsa/vol-app/issues/1845)) ([6abb4d8](https://github.com/dvsa/vol-app/commit/6abb4d8897a33cf4bbb9c4739e107a91caacafe5))
* docs snyk vulnerabilities ([#1825](https://github.com/dvsa/vol-app/issues/1825)) ([7721035](https://github.com/dvsa/vol-app/commit/7721035b5b0270d8cc3a06bd15cdbe816e0b91b2))
* ensure query params do not override hiding external docs ([1380ee5](https://github.com/dvsa/vol-app/commit/1380ee5183ac3ed5286ab328d7c23e7f71fdad1c))
* hide external docs for unsubmitted applications ([4715922](https://github.com/dvsa/vol-app/commit/47159226f917c37aea3821e5ab395bc6ef1aa9cc))
* hide idp guidance on unrelated upload forms ([#1823](https://github.com/dvsa/vol-app/issues/1823)) ([66c4e6c](https://github.com/dvsa/vol-app/commit/66c4e6c53ae6e3eb83703382fcdcd499dfd2e2b7))
* **internal:** inject form helper into financial evidence assessment controller ([#1811](https://github.com/dvsa/vol-app/issues/1811)) ([dbff68e](https://github.com/dvsa/vol-app/commit/dbff68edbf263f187d12e2e4f0337630aeb0819a))
* keep letter variant dropdowns selected when editing a section variant ([#1816](https://github.com/dvsa/vol-app/issues/1816)) ([aa89e15](https://github.com/dvsa/vol-app/commit/aa89e15374a113878d7b50f6580ed7c49ce87eec))
* let admins name letter to-dos VOL-7649 ([#1836](https://github.com/dvsa/vol-app/issues/1836)) ([b28c97b](https://github.com/dvsa/vol-app/commit/b28c97b9ab5202221c28a297b49ea8f33a52468f))
* retain supporting evidence after removing a document (vol-5605) ([#1818](https://github.com/dvsa/vol-app/issues/1818)) ([641c379](https://github.com/dvsa/vol-app/commit/641c37905091b5e1f5910b1e639a2dbaadcf0a43))
* show knowledge and experience ([#1835](https://github.com/dvsa/vol-app/issues/1835)) ([61fb2c2](https://github.com/dvsa/vol-app/commit/61fb2c280851c23ec78a07c3fad3220d27e00907))

## [9.4.0](https://github.com/dvsa/vol-app/compare/v9.3.0...v9.4.0) (2026-09-28)


### Features

* add knowledge and experience section for new applications VOL-7423 ([#1782](https://github.com/dvsa/vol-app/issues/1782)) ([5b62d77](https://github.com/dvsa/vol-app/commit/5b62d77bdb5c5b279759c3ef878de4fc299c2d28))
* add sas extract storage s3 perms ([#1774](https://github.com/dvsa/vol-app/issues/1774)) ([7f31dbb](https://github.com/dvsa/vol-app/commit/7f31dbbb08c36c838119053ec998ec3cd99f3b8f))
* added inset text to annotated form for financial evidence section ([#1745](https://github.com/dvsa/vol-app/issues/1745)) ([253d634](https://github.com/dvsa/vol-app/commit/253d6348051657ae21b66547fb29e44685c60965))
* **cdn:** update govuk-frontend to v6.5.0 ([#1769](https://github.com/dvsa/vol-app/issues/1769)) ([c531b52](https://github.com/dvsa/vol-app/commit/c531b52511a42eca284c57c91040257cc802eb7d))
* idp stage 3 (process analysis results) ([#1764](https://github.com/dvsa/vol-app/issues/1764)) ([510beba](https://github.com/dvsa/vol-app/commit/510bebac2f4325a4d950ecfae7d369a110438894))
* liquibase cd hardening ([#1773](https://github.com/dvsa/vol-app/issues/1773)) ([f07b64c](https://github.com/dvsa/vol-app/commit/f07b64cc61fa66e55f533d7b5baf0117a5db0c6a))
* resolve letter grabs at generation time VOL-7584 ([#1791](https://github.com/dvsa/vol-app/issues/1791)) ([b1906fb](https://github.com/dvsa/vol-app/commit/b1906fbca818010563923d1621a4c0d7ff8a969a))
* **terraform:** point dev, int and reg GOV.UK Sign In at the nonprod mock ([#1794](https://github.com/dvsa/vol-app/issues/1794)) ([0e67a26](https://github.com/dvsa/vol-app/commit/0e67a26453395e787da9b8ae0efe72e48a1e47c3))
* update extract jobs ([#1801](https://github.com/dvsa/vol-app/issues/1801)) ([a596090](https://github.com/dvsa/vol-app/commit/a596090615757863fb614b38f03c8e48f8d1d333))
* upgrade to doctrine orm 3.7.1 and fix most schema drift issues VOL-7070 VOL-7481 ([#1721](https://github.com/dvsa/vol-app/issues/1721)) ([432e036](https://github.com/dvsa/vol-app/commit/432e036cffbba94fb20be1eee58455c71e57b6c8))
* vol 7469 duplicate vehicle letter email ([#1766](https://github.com/dvsa/vol-app/issues/1766)) ([4d2d88d](https://github.com/dvsa/vol-app/commit/4d2d88dc14bf99b62451c149208c447e5ae65a85))
* vol-7442 block digital surrender for licences with queued revocation ([#1716](https://github.com/dvsa/vol-app/issues/1716)) ([0c6bcf5](https://github.com/dvsa/vol-app/commit/0c6bcf5dc2187ed248af37eb251a9068b7e863a7))


### Bug Fixes

* allow printing of HTML snapshots ([#1792](https://github.com/dvsa/vol-app/issues/1792)) ([8ed627c](https://github.com/dvsa/vol-app/commit/8ed627c879579f398e6e83eb02e4658dfd330a7f))
* **api:** record uploaded knowledge and experience evidence on the snapshot when OLAT is also ticked VOL-7423 ([#1809](https://github.com/dvsa/vol-app/issues/1809)) ([a75a3e7](https://github.com/dvsa/vol-app/commit/a75a3e73762408775320e73d7182f7b6db4daf68))
* correct batch syntax on ni compliance ([#1802](https://github.com/dvsa/vol-app/issues/1802)) ([989a228](https://github.com/dvsa/vol-app/commit/989a2288c10cc4c629065753aa444c258f11518a))
* created and moved the IDP analysed event to it's own batch job queue ([#1771](https://github.com/dvsa/vol-app/issues/1771)) ([c0022af](https://github.com/dvsa/vol-app/commit/c0022aff6e554dcbcf119e8ef4a9e5a8d91874da))
* documentation security scan now runs correctly, plus advisories cleared VOL-7606 ([#1808](https://github.com/dvsa/vol-app/issues/1808)) ([cabd5e4](https://github.com/dvsa/vol-app/commit/cabd5e47838f840c981c22c81182d3a01ee5df70))
* letters feedback ([#1798](https://github.com/dvsa/vol-app/issues/1798)) ([18842bb](https://github.com/dvsa/vol-app/commit/18842bb7f35e2fe9d421c8dd2eb6e462f6e153a5))
* NI extract MariaDB dump arguments ([#1772](https://github.com/dvsa/vol-app/issues/1772)) ([c364a80](https://github.com/dvsa/vol-app/commit/c364a808409e1c7936f261c77275d04e7509d51b))
* pass analysis_token/execution_arn as batch job parameters ([#1775](https://github.com/dvsa/vol-app/issues/1775)) ([85431da](https://github.com/dvsa/vol-app/commit/85431da95ce6867dd792c6b218b3166da4c35cd3))
* some tests weren't being run by the suite, some also required fixes VOL-7579 ([#1786](https://github.com/dvsa/vol-app/issues/1786)) ([2ca58b2](https://github.com/dvsa/vol-app/commit/2ca58b2d30566e02d6e958af63762e456f5d2b11))
* sort mockery test leaks ([#1767](https://github.com/dvsa/vol-app/issues/1767)) ([a5b96b7](https://github.com/dvsa/vol-app/commit/a5b96b7dff3792a5b77fc57f5349974f87396c22))
* stop sm from double stringifying json object & update FI10 to use ApplicationDate rather than DocumentUploadDate ([#1777](https://github.com/dvsa/vol-app/issues/1777)) ([07685d4](https://github.com/dvsa/vol-app/commit/07685d4ba6bd3c4b828b8c1bcf81eb8dfe488af1))
* trim whitespace in multi-column sort/order (breaks Add PI on Doctrine ORM 3) ([#1785](https://github.com/dvsa/vol-app/issues/1785)) ([5fccc49](https://github.com/dvsa/vol-app/commit/5fccc49083047b3d27a0e365f65182ab00340317))
* update phpseclib patch version for security update ([#1780](https://github.com/dvsa/vol-app/issues/1780)) ([15f6403](https://github.com/dvsa/vol-app/commit/15f64039978b8ef76e4b1337e00110175031128a))
* versioned repository fetchById passed a null hydration mode to ORM 3 ([#1787](https://github.com/dvsa/vol-app/issues/1787)) ([4cde91a](https://github.com/dvsa/vol-app/commit/4cde91af9180bd6f9df8325f6a918a7afb56ea5f))

## [9.3.0](https://github.com/dvsa/vol-app/compare/v9.2.2...v9.3.0) (2026-09-07)


### Features

* update process inbox timing to 7am ([#1762](https://github.com/dvsa/vol-app/issues/1762)) ([5403453](https://github.com/dvsa/vol-app/commit/54034538482c6b1c52fb8aac85550b315b228e7f))


### Bug Fixes

* **api:** neutralise the AWS egress proxy in the local config template ([#1763](https://github.com/dvsa/vol-app/issues/1763)) ([0541c0e](https://github.com/dvsa/vol-app/commit/0541c0ef4f88c1204390fee47c75c64fe62c1318))
* update sas extract script ([#1761](https://github.com/dvsa/vol-app/issues/1761)) ([933bf9b](https://github.com/dvsa/vol-app/commit/933bf9bbb1974b57454c89faab218bd6b88ae895))
* updates to MariaDB dump ([#1760](https://github.com/dvsa/vol-app/issues/1760)) ([b7e7dd7](https://github.com/dvsa/vol-app/commit/b7e7dd74dc3fe2f502d89a806c01a4dca745d84b))
* vol 6118 open cases filtering bug ([#1705](https://github.com/dvsa/vol-app/issues/1705)) ([632c2e8](https://github.com/dvsa/vol-app/commit/632c2e84bb2624222eb18532cc3d742f2b66a437))

## [9.2.2](https://github.com/dvsa/vol-app/compare/v9.2.1...v9.2.2) (2026-09-04)


### Bug Fixes

* input and output mapping for SM add missing policies and amend access for sweeper ([#1747](https://github.com/dvsa/vol-app/issues/1747)) ([b514f42](https://github.com/dvsa/vol-app/commit/b514f42e90b695a009fa52ae592ea8e653c9443e))
* match dev for perms ([#1756](https://github.com/dvsa/vol-app/issues/1756)) ([1365e19](https://github.com/dvsa/vol-app/commit/1365e194eaa37d7e315526f6e5c917aadbf52ffd))
* sweeper command created_on returning raw value and handle formatting ([#1758](https://github.com/dvsa/vol-app/issues/1758)) ([c6c58ba](https://github.com/dvsa/vol-app/commit/c6c58ba9238bb6466142e7e20b2be03b6defa794))
* webdav to s3 sync broken on int/qa reverting to webdav for now ([#1754](https://github.com/dvsa/vol-app/issues/1754)) ([8efc930](https://github.com/dvsa/vol-app/commit/8efc9303f3e73bcd35ea946b8e1b90702932e942))

## [9.2.1](https://github.com/dvsa/vol-app/compare/v9.2.0...v9.2.1) (2026-09-02)


### Bug Fixes

* bound and proxy the EventBridge client so a failed emit cannot hang submission ([#1752](https://github.com/dvsa/vol-app/issues/1752)) ([4845106](https://github.com/dvsa/vol-app/commit/4845106e30d157f821949fc5a79ff0f02c1d2e4d))

## [9.2.0](https://github.com/dvsa/vol-app/compare/v9.1.0...v9.2.0) (2026-09-01)


### Features

* 7490 update sas mi extract ([#1717](https://github.com/dvsa/vol-app/issues/1717)) ([f84db10](https://github.com/dvsa/vol-app/commit/f84db10c73de2c12fd2ff22135edcb290efef6e5))
* 7499 put events permissions ([#1722](https://github.com/dvsa/vol-app/issues/1722)) ([9eca4ff](https://github.com/dvsa/vol-app/commit/9eca4ff03389309cb27ae1f2b25530fc6035fa41))
* add analyse financial document state machine ([#1731](https://github.com/dvsa/vol-app/issues/1731)) ([3422fc7](https://github.com/dvsa/vol-app/commit/3422fc70160cd780d1667990b85570aa307f7145))
* add binary & enum support for entity generator ([#1744](https://github.com/dvsa/vol-app/issues/1744)) ([fcaf3a2](https://github.com/dvsa/vol-app/commit/fcaf3a25d32ca2c94e6f26f5c848505fa6ff7863))
* add caseworker first name and phone VOL grabs ([#1735](https://github.com/dvsa/vol-app/issues/1735)) ([679e0fd](https://github.com/dvsa/vol-app/commit/679e0fdb2e411623b5d6322d70aae5b0a6d64404))
* add reg environment to the clear cache workflow ([#1739](https://github.com/dvsa/vol-app/issues/1739)) ([4f65e8e](https://github.com/dvsa/vol-app/commit/4f65e8e570da54746cdb6600a47c8f870526907e))
* **api:** cache the Cognito JWKS - VOL-7508 ([#1737](https://github.com/dvsa/vol-app/issues/1737)) ([dc1ea8c](https://github.com/dvsa/vol-app/commit/dc1ea8ca7ae34b5dc9e7d2c0ffa74b7f9a4e6113))
* cpms hybrid gateway vol 7496 ([#1714](https://github.com/dvsa/vol-app/issues/1714)) ([d33c7ef](https://github.com/dvsa/vol-app/commit/d33c7ef13d29c2e49e235c2e1f21e9de8f782a5c))
* emit financial evidence analysis events on application submit, with sweeper backstop VOL-7438 ([#1680](https://github.com/dvsa/vol-app/issues/1680)) ([edf8505](https://github.com/dvsa/vol-app/commit/edf850544303155b33f44644692d3bac8b0f2890))
* letter builder ux improvements ([#1708](https://github.com/dvsa/vol-app/issues/1708)) ([e242f5e](https://github.com/dvsa/vol-app/commit/e242f5ef5e823c4846ffa59b416e52f631b79399))
* olcs-transfer, olcs-logging, olcs-utils PHP 8.5 support - added transient vol-logging-mvc ([#1730](https://github.com/dvsa/vol-app/issues/1730)) ([da5d29b](https://github.com/dvsa/vol-app/commit/da5d29b01f98240265b52bc391794c5f8f1952cd))
* test surefire bump in dvsa github actions ([#1725](https://github.com/dvsa/vol-app/issues/1725)) ([d672767](https://github.com/dvsa/vol-app/commit/d672767164eb91af098397dcf94af5f9e6d423bf))
* trigger CD (tests did not run in last merge) ([#1724](https://github.com/dvsa/vol-app/issues/1724)) ([bd77f0d](https://github.com/dvsa/vol-app/commit/bd77f0da52b184fa7939840d3a38a454b4b3928c))
* use main ([#1732](https://github.com/dvsa/vol-app/issues/1732)) ([74f9217](https://github.com/dvsa/vol-app/commit/74f92173ddf3c35cc0b986e0a2c833f60c91056a))


### Bug Fixes

* add missing iam role for parent state machine to listen to child state machines ([#1741](https://github.com/dvsa/vol-app/issues/1741)) ([dbaf7b5](https://github.com/dvsa/vol-app/commit/dbaf7b57ca4c4e7fcf5790bea89bdd84ca6f3102))
* add secret param for otp generation ([#1715](https://github.com/dvsa/vol-app/issues/1715)) ([def8252](https://github.com/dvsa/vol-app/commit/def825275ec54bab7264bbf35260bb98ffe18097))
* build, test and deploy on changes under lib/ ([#1719](https://github.com/dvsa/vol-app/issues/1719)) ([07260b3](https://github.com/dvsa/vol-app/commit/07260b3a37fac389e64bd54fe67ee9159bb6985d))
* letters editor save and modal styling ([#1734](https://github.com/dvsa/vol-app/issues/1734)) ([431bb98](https://github.com/dvsa/vol-app/commit/431bb98e23a0f2e4c2235537750a61f93de8d512))
* main ci failures cleared ([#1720](https://github.com/dvsa/vol-app/issues/1720)) ([2556046](https://github.com/dvsa/vol-app/commit/2556046c3c498e3484122a7082b998a559d5c172))
* onelogin callback replay guard ([#1743](https://github.com/dvsa/vol-app/issues/1743)) ([5d02d95](https://github.com/dvsa/vol-app/commit/5d02d958e922b67536e031f9c7e8cd5014e7c0a3))
* remove debugging from prod ([#1713](https://github.com/dvsa/vol-app/issues/1713)) ([a9c6a84](https://github.com/dvsa/vol-app/commit/a9c6a847947e2cb1388cea0579ef97e9d1e8898f))
* return annotations to Si.php ([#1718](https://github.com/dvsa/vol-app/issues/1718)) ([a851b20](https://github.com/dvsa/vol-app/commit/a851b20699f131c9dfa5ceb4b062fd6b0fe1b854))
* stop the editor flush marking saved content as unsaved ([#1736](https://github.com/dvsa/vol-app/issues/1736)) ([807bfab](https://github.com/dvsa/vol-app/commit/807bfabadf1d9593cc4de6bd7a520385b4aa85fe))
* trigger CD ([#1726](https://github.com/dvsa/vol-app/issues/1726)) ([37a33ad](https://github.com/dvsa/vol-app/commit/37a33ad70279232ddb4eb75d5a40ff942214586e))
* upgrade docusaurus, fix security advisories on VOL documentation website, add to CI jobs ([#1723](https://github.com/dvsa/vol-app/issues/1723)) ([246a520](https://github.com/dvsa/vol-app/commit/246a520d5dbb0b168ac742d9f6cf6a90ba785666))
* vol 5981 view unrelated penalty from other cases bug ([#1553](https://github.com/dvsa/vol-app/issues/1553)) ([a15dd8f](https://github.com/dvsa/vol-app/commit/a15dd8f781bab01eb228c7266d4b725314786c35))
* vol 5983 fee from unrelated recorded bug ([#1523](https://github.com/dvsa/vol-app/issues/1523)) ([f6560e1](https://github.com/dvsa/vol-app/commit/f6560e1856f78a7eb87ce70804cfe630a2566e0d))

## [9.1.0](https://github.com/dvsa/vol-app/compare/v9.0.0...v9.1.0) (2026-08-10)


### Features

* 7078 update prod tasks ([#1702](https://github.com/dvsa/vol-app/issues/1702)) ([af767ff](https://github.com/dvsa/vol-app/commit/af767ffe5c66b3ed2c2966d5e60d236663f9e34e))
* add Deploy Env From Branch workflow ([#1704](https://github.com/dvsa/vol-app/issues/1704)) ([9492e39](https://github.com/dvsa/vol-app/commit/9492e392f84f1608474d1bb74e043cbfafed012b))
* add idp extraction state machine within vol app ([#1668](https://github.com/dvsa/vol-app/issues/1668)) ([9bc5c0a](https://github.com/dvsa/vol-app/commit/9bc5c0aa264305b287ae51e038ffbf07b6848577))
* **api:** validate doctrine entities with phpstan-doctrine, fix entity generator docblocks VOL-6959 ([#1662](https://github.com/dvsa/vol-app/issues/1662)) ([1cad729](https://github.com/dvsa/vol-app/commit/1cad7296f90180b0909772f2fef4c50dcdf2526c))
* enable gotenberg prod ([#1683](https://github.com/dvsa/vol-app/issues/1683)) ([6cd002b](https://github.com/dvsa/vol-app/commit/6cd002b3d51a0b877e7a7de92f85aba34f2acdc9))
* integration test bootstrap VOL-7480 ([#1681](https://github.com/dvsa/vol-app/issues/1681)) ([052eee2](https://github.com/dvsa/vol-app/commit/052eee27df9bd4b341abee4d3f5d919d4a58db21))
* letter type builder ([#1700](https://github.com/dvsa/vol-app/issues/1700)) ([d3e4a34](https://github.com/dvsa/vol-app/commit/d3e4a34d1bfb4b2ac64238af67d68dfff3179f58))
* replace doctrine-orm-module with roave/psr-container-doctrine VOL-7036 ([#1673](https://github.com/dvsa/vol-app/issues/1673)) ([dfcba35](https://github.com/dvsa/vol-app/commit/dfcba354ebb139f99300721bf3c106e5fde09b2f))
* retrieve file via email link with optional OTP gate ([#1684](https://github.com/dvsa/vol-app/issues/1684)) ([b176a58](https://github.com/dvsa/vol-app/commit/b176a58b260cc6ef7620e773772b87463f57083f))
* security hardening - enhanced escaping of tables and in CSV creation. Log sanitisation, redirects, headers, downloads VOL-6509 ([#1706](https://github.com/dvsa/vol-app/issues/1706)) ([356bbc9](https://github.com/dvsa/vol-app/commit/356bbc98babf732d1455f743208a4869170d1822))
* swap lamians cache for symfony cache (PSR-6) VOL-6110 ([#1651](https://github.com/dvsa/vol-app/issues/1651)) ([dc61599](https://github.com/dvsa/vol-app/commit/dc61599f43deb44a8ad26855d59efc53c3366b5a))
* update govuk-frontend to v6.4.0 ([#1701](https://github.com/dvsa/vol-app/issues/1701)) ([83495d8](https://github.com/dvsa/vol-app/commit/83495d8f203d32f763e3a063187e5d4f5eafdcf2))
* vol-7070 Convert Retrieval entities to Doctrine attributes ([#1697](https://github.com/dvsa/vol-app/issues/1697)) ([02d3865](https://github.com/dvsa/vol-app/commit/02d38657b48e1f0c258609fed2411ed4502582ec))


### Bug Fixes

* 7078 anon updates image ([#1682](https://github.com/dvsa/vol-app/issues/1682)) ([5d806d4](https://github.com/dvsa/vol-app/commit/5d806d48fbe78d3b1c0274a5f37251c009e4ec49))
* add correct password ([#1687](https://github.com/dvsa/vol-app/issues/1687)) ([b615a04](https://github.com/dvsa/vol-app/commit/b615a0404f8aba418e0e758b64887c92f45af630))
* added ni job permissions for production environments as well as correcting account number to prod for RDS instances ([#1610](https://github.com/dvsa/vol-app/issues/1610)) ([f3a3642](https://github.com/dvsa/vol-app/commit/f3a3642fae07cc8738ce92ecdd9a68f12909b381))
* another param ([#1689](https://github.com/dvsa/vol-app/issues/1689)) ([8cf8bd2](https://github.com/dvsa/vol-app/commit/8cf8bd2a0a7ca0890b042b02b71de25fa0d22f80))
* **api:** apply revised general conditions wording to GB standard licence docs VOL-6958 ([#1677](https://github.com/dvsa/vol-app/issues/1677)) ([985083e](https://github.com/dvsa/vol-app/commit/985083e89f846ccff224942bf4feaea151a0af7b))
* **api:** omit fatal error detail from the 500 response body VOL-2515 ([#1685](https://github.com/dvsa/vol-app/issues/1685)) ([1fe6277](https://github.com/dvsa/vol-app/commit/1fe627743ee82cf22a26dd270bb361caa112e774))
* **api:** process remaining NTU applications when one fails and report each failure reason ([#1674](https://github.com/dvsa/vol-app/issues/1674)) ([7e3cd28](https://github.com/dvsa/vol-app/commit/7e3cd283cf963e84617f2ebc337af4fb33d7f77a))
* bda project description to not fail regex check ([#1675](https://github.com/dvsa/vol-app/issues/1675)) ([b53260b](https://github.com/dvsa/vol-app/commit/b53260bba50b58f1481502afd4c772b7c43dcac0))
* correct command in int, pp and prod for ni-compliance job ([#1678](https://github.com/dvsa/vol-app/issues/1678)) ([88fd67a](https://github.com/dvsa/vol-app/commit/88fd67a015ec232c3a2fef38780d917cf7fad2fc))
* parameter dependencies and paths ([#1672](https://github.com/dvsa/vol-app/issues/1672)) ([3a74467](https://github.com/dvsa/vol-app/commit/3a744670f9b0ba12a281fe84640b82bda6088e98))
* s3 changes ([#1691](https://github.com/dvsa/vol-app/issues/1691)) ([73d4773](https://github.com/dvsa/vol-app/commit/73d477365c5324764aa51a9071e551e1e8f93e05))
* **selfserve:** stop a failed conversation submit recursing until the worker dies VOL-7492 ([#1695](https://github.com/dvsa/vol-app/issues/1695)) ([229e10a](https://github.com/dvsa/vol-app/commit/229e10a3e7f4ae4221067c183fbae9d5d11c2fa0))
* update proxy setup ([#1670](https://github.com/dvsa/vol-app/issues/1670)) ([937269e](https://github.com/dvsa/vol-app/commit/937269e5b251abce9eb14f332df72c168a1bcee2))

## [9.0.0](https://github.com/dvsa/vol-app/compare/v8.1.3...v9.0.0) (2026-07-21)


### ⚠ BREAKING CHANGES

* upgrades PHP 8.4, PhpUnit 13, bumped various dependencies, increased test strictness VOL-6520 ([#1638](https://github.com/dvsa/vol-app/issues/1638))

### Features

* add new parameters reg ([#1667](https://github.com/dvsa/vol-app/issues/1667)) ([18ded52](https://github.com/dvsa/vol-app/commit/18ded526b48ea5522edbd6b0671da5ce18a9fd25))
* add reg env infra ([#1628](https://github.com/dvsa/vol-app/issues/1628)) ([47dbce7](https://github.com/dvsa/vol-app/commit/47dbce785d93773f584ca0fab5c6be1c3c0fbaf5))
* convert doctrine entities to attributes, fix refdata translations, update entity generator (with new generator tests) VOL-7037 ([#1601](https://github.com/dvsa/vol-app/issues/1601)) ([d344177](https://github.com/dvsa/vol-app/commit/d34417774bbfbaf00b1f5a4ef02dfe9673cc4c92))
* introduce idp module to tf and add the classify document step function ([#1632](https://github.com/dvsa/vol-app/issues/1632)) ([78b77ec](https://github.com/dvsa/vol-app/commit/78b77ec930305b338a2d4105052c9457c2b14bc6))
* update govuk-frontend to v6.3.0 ([#1645](https://github.com/dvsa/vol-app/issues/1645)) ([d196e12](https://github.com/dvsa/vol-app/commit/d196e1246879b42b0eec7e2a705c0ed4c9730c9d))
* update workflows reg ([#1640](https://github.com/dvsa/vol-app/issues/1640)) ([04f4a4e](https://github.com/dvsa/vol-app/commit/04f4a4e4cdd9660d5f8ea0ebb38bf6e8e5e2ee93))
* upgrades PHP 8.4, PhpUnit 13, bumped various dependencies, increased test strictness VOL-6520 ([#1638](https://github.com/dvsa/vol-app/issues/1638)) ([eb0d2ba](https://github.com/dvsa/vol-app/commit/eb0d2ba290279b7094a6a96d6a8a300d8ed6ea59))


### Bug Fixes

* 7137 mysql more delim changes ([#1655](https://github.com/dvsa/vol-app/issues/1655)) ([f6ba2e2](https://github.com/dvsa/vol-app/commit/f6ba2e2ed718f7b25ad507d34fe4ebd6b83a2a0d))
* absolute references in NI extract ([#1664](https://github.com/dvsa/vol-app/issues/1664)) ([f59499f](https://github.com/dvsa/vol-app/commit/f59499facca1c74e0539a3858ee252abf1b40a85))
* add permission for all environments to the ni extract bucket ([#1669](https://github.com/dvsa/vol-app/issues/1669)) ([5177215](https://github.com/dvsa/vol-app/commit/51772157761cb50035aa155cdd9f2e8b833f6cb1))
* add reg to secrets ([#1656](https://github.com/dvsa/vol-app/issues/1656)) ([c30c81a](https://github.com/dvsa/vol-app/commit/c30c81a1bcc41bb50a28ff65062a14b4c4e823ee))
* add reg workflows ([#1660](https://github.com/dvsa/vol-app/issues/1660)) ([4abd13e](https://github.com/dvsa/vol-app/commit/4abd13eb76f66249db181ae762f74538cbcca035))
* **api:** correct NTU date comparison so process-ntu selects applications ([#1614](https://github.com/dvsa/vol-app/issues/1614)) ([2e0e0db](https://github.com/dvsa/vol-app/commit/2e0e0db08a9e082afad99cffe4bad7e74f3383cf))
* **api:** distinguish transaction reports from bank statements ([#1641](https://github.com/dvsa/vol-app/issues/1641)) ([e2cad9b](https://github.com/dvsa/vol-app/commit/e2cad9b05b5f9bfaef72cca9bdb132ee6827993d))
* correct qa/int mail dsn ([#1647](https://github.com/dvsa/vol-app/issues/1647)) ([fe8bd90](https://github.com/dvsa/vol-app/commit/fe8bd90f94fa67bb2ddb9218761a9cd52817ef98))
* delim order ([#1650](https://github.com/dvsa/vol-app/issues/1650)) ([565b92a](https://github.com/dvsa/vol-app/commit/565b92ab7143b49959b7b18157b4c87943a9f839))
* letters admin updates batch3 vol 7305 ([#1642](https://github.com/dvsa/vol-app/issues/1642)) ([8e6b0ae](https://github.com/dvsa/vol-app/commit/8e6b0ae386271234d5257c3a9b9f35d8d91cdd66))
* remove stripping delimiter ([#1653](https://github.com/dvsa/vol-app/issues/1653)) ([74fafbb](https://github.com/dvsa/vol-app/commit/74fafbbee82370994df90ebaeebb966f3ec6023b))
* restore CSV exports broken by toIterable() migration (VOL-7445) ([#1652](https://github.com/dvsa/vol-app/issues/1652)) ([8eba538](https://github.com/dvsa/vol-app/commit/8eba5388cb1aabc0822c394a6f318f4e8121dbd3))
* smoke on dev ([#1648](https://github.com/dvsa/vol-app/issues/1648)) ([881c84a](https://github.com/dvsa/vol-app/commit/881c84a4dbad1d40ee8820f33ca03db477b6c04a))
* sql delete statement ([#1661](https://github.com/dvsa/vol-app/issues/1661)) ([db4b189](https://github.com/dvsa/vol-app/commit/db4b189a10e50cd6772d28d3d93ac53d5a71677a))
* syntax ([#1659](https://github.com/dvsa/vol-app/issues/1659)) ([17f62d2](https://github.com/dvsa/vol-app/commit/17f62d2728c101084ab7f8a9377f648bbedd60aa))
* update lint version ([#1646](https://github.com/dvsa/vol-app/issues/1646)) ([90950a7](https://github.com/dvsa/vol-app/commit/90950a73247f960a7a4f41c7eb5f83957c9733c7))
* use correct iam policy action for classify step ([#1639](https://github.com/dvsa/vol-app/issues/1639)) ([376dd76](https://github.com/dvsa/vol-app/commit/376dd76a35d2d9ed8d91058abfce5493108bcdba))
* wrong env name ([#1644](https://github.com/dvsa/vol-app/issues/1644)) ([d39ff9a](https://github.com/dvsa/vol-app/commit/d39ff9a40c90d54175d2b003f72e4dfabf04eb2a))

## [8.1.3](https://github.com/dvsa/vol-app/compare/v8.1.2...v8.1.3) (2026-07-07)


### Bug Fixes

* bump app/api for re-cut after issue with cd run ([#1635](https://github.com/dvsa/vol-app/issues/1635)) ([92e02e7](https://github.com/dvsa/vol-app/commit/92e02e72aa6d40358f48b27849c408e607922a07))

## [8.1.2](https://github.com/dvsa/vol-app/compare/v8.1.1...v8.1.2) (2026-07-07)


### Bug Fixes

* data export S3 upload fatals since aws-sdk/guzzle security bump ([#1633](https://github.com/dvsa/vol-app/issues/1633)) ([f22d8ba](https://github.com/dvsa/vol-app/commit/f22d8ba621f8408b481e62d89647be9f1186586b))
* gotenberg alignment fixes ([#1630](https://github.com/dvsa/vol-app/issues/1630)) ([8969791](https://github.com/dvsa/vol-app/commit/8969791f70e6e6a9ffdf2575630c71aabedba79e))

## [8.1.1](https://github.com/dvsa/vol-app/compare/v8.1.0...v8.1.1) (2026-07-06)


### Bug Fixes

* amend to use basic auth on header and not bearer ([#1625](https://github.com/dvsa/vol-app/issues/1625)) ([d9893c2](https://github.com/dvsa/vol-app/commit/d9893c2f736c8b36ed962b0ecd30145c5b149272))

## [8.1.0](https://github.com/dvsa/vol-app/compare/v8.0.0...v8.1.0) (2026-07-03)


### Features

* 7290 CD test approvals part one ([#1616](https://github.com/dvsa/vol-app/issues/1616)) ([e29b2d2](https://github.com/dvsa/vol-app/commit/e29b2d2268d8e383a161879562dfdc438c8bf777))
* absorb olcs-auth into the vol-app repo VOL-7258 ([1248c6b](https://github.com/dvsa/vol-app/commit/1248c6b2ddae10def3eb60ca130920758c49de44))
* absorb olcs-auth library into vol-app repo VOL-7258 ([7503168](https://github.com/dvsa/vol-app/commit/7503168e8a44e3351d3f6976d44f7fbf5da70442))
* **api:** add belongs-to validators for fee and serious infringement VOL-5981 VOL-5983 ([#1609](https://github.com/dvsa/vol-app/issues/1609)) ([bdd6a46](https://github.com/dvsa/vol-app/commit/bdd6a46c9ca2169d809e0f87ad6280c6fbda485f))
* applied Doctrine Rector compatibility changes ([#1588](https://github.com/dvsa/vol-app/issues/1588)) ([e988b91](https://github.com/dvsa/vol-app/commit/e988b918c6d01a1012b06b355a26a57a44664553))
* bus reg task list defaulted ([#1612](https://github.com/dvsa/vol-app/issues/1612)) ([ed04b93](https://github.com/dvsa/vol-app/commit/ed04b930ced6c2b73e04109dfc402dbdcb58db1e))
* sabre webdav server implementation to replace external webdav a… ([#1330](https://github.com/dvsa/vol-app/issues/1330)) ([e7ecff7](https://github.com/dvsa/vol-app/commit/e7ecff7d831cbaa1886b4c52e1118279423dd028))


### Bug Fixes

* add permissions required for data anon job to be tested in int ([#1599](https://github.com/dvsa/vol-app/issues/1599)) ([7d606b4](https://github.com/dvsa/vol-app/commit/7d606b44f7f002c5d801ff96e142cf9359697c86))
* amend parent shell script to hopefully handle delimiter better ([#1603](https://github.com/dvsa/vol-app/issues/1603)) ([5008dc6](https://github.com/dvsa/vol-app/commit/5008dc6dc60895f5bd2f5e7fe1e1348f320e2d95))
* cluster naming now follows vol-app conventions ([#1600](https://github.com/dvsa/vol-app/issues/1600)) ([9b9d720](https://github.com/dvsa/vol-app/commit/9b9d72019c8255ece461738adab6e15c57f1b4da))
* correct bucket name ([#1624](https://github.com/dvsa/vol-app/issues/1624)) ([a76ff68](https://github.com/dvsa/vol-app/commit/a76ff68c75a0a19de16f0f9451c78e3ec15a5041))
* initial concat statement with semi-colon was causing some issues due to inconsistency in delimiter ([#1615](https://github.com/dvsa/vol-app/issues/1615)) ([4d89063](https://github.com/dvsa/vol-app/commit/4d89063c144d151f23e6eca3c845032f179cb69c))
* ni delimiter statements ([#1613](https://github.com/dvsa/vol-app/issues/1613)) ([e757140](https://github.com/dvsa/vol-app/commit/e757140beab6e8b840ffa007e3a46b8514767cf3))
* ni sp generation fix ([#1611](https://github.com/dvsa/vol-app/issues/1611)) ([9566b6e](https://github.com/dvsa/vol-app/commit/9566b6e1ae7e158544cd8a400cf7163fe5bcefdf))
* ni sql errors ([#1595](https://github.com/dvsa/vol-app/issues/1595)) ([c9a48e2](https://github.com/dvsa/vol-app/commit/c9a48e2f510cc579ef9993c8dcffe33b92fed7dd))
* outputting and overwriting the debug files to a sql files to debug ([#1621](https://github.com/dvsa/vol-app/issues/1621)) ([8961bc3](https://github.com/dvsa/vol-app/commit/8961bc3993dce8f659082f1e6ec744c99fa839d0))
* prevent bold in Notify md conversion; value-driven send_all_mail_to ([#1620](https://github.com/dvsa/vol-app/issues/1620)) ([4b896e0](https://github.com/dvsa/vol-app/commit/4b896e0b090aad3d763eea7c57dc6ff31fae4d10))
* print sql statements so you can see the malformed statement ([#1618](https://github.com/dvsa/vol-app/issues/1618)) ([e73f1ab](https://github.com/dvsa/vol-app/commit/e73f1abd2180fdfc67b4ca5a2be5c0cc72cb71d3))
* refactor to use source ([#1606](https://github.com/dvsa/vol-app/issues/1606)) ([6439230](https://github.com/dvsa/vol-app/commit/6439230647dbcf13e0bf88f93b561fdc03aca3fb))
* removing manual test approval gates ([#1622](https://github.com/dvsa/vol-app/issues/1622)) ([202c53a](https://github.com/dvsa/vol-app/commit/202c53af64c40d88b42e1d46e0f8b2163d3a27ee))
* rewrite selfserve/internal URIs in Notify markdown body ([#1623](https://github.com/dvsa/vol-app/issues/1623)) ([47e9fc2](https://github.com/dvsa/vol-app/commit/47e9fc2a22e23024f925caa8cbfcd0d5dadb1f22))
* route Notify client via shared egress proxy; fix HTMLPurifier cache path ([#1608](https://github.com/dvsa/vol-app/issues/1608)) ([de872da](https://github.com/dvsa/vol-app/commit/de872da02991907290b5a39df4adcd93d6b84a41))
* sql formatting ([#1604](https://github.com/dvsa/vol-app/issues/1604)) ([ba07e98](https://github.com/dvsa/vol-app/commit/ba07e98552b9dc2cb89119056c1a458da4f05a6d))
* sql issue not being passed back successfully ([#1617](https://github.com/dvsa/vol-app/issues/1617)) ([231e08f](https://github.com/dvsa/vol-app/commit/231e08f986c06ea8c08975c209c1e24b4c3a1d54))
* update review and declaration wording for psv continuations ([#1607](https://github.com/dvsa/vol-app/issues/1607)) ([727b786](https://github.com/dvsa/vol-app/commit/727b7865563d2f9cf4d677eaedb55be56e45194d))
* use python rather than sed for the substitution given busybox behaviour ([#1605](https://github.com/dvsa/vol-app/issues/1605)) ([088a1db](https://github.com/dvsa/vol-app/commit/088a1db5e534c993606c92b1ad24c9e7ff7ca106))
* vol 6118 open case listings error ([#1597](https://github.com/dvsa/vol-app/issues/1597)) ([827e038](https://github.com/dvsa/vol-app/commit/827e03829e5f1171984d79bb0300a246cba0d2d1))

## [8.0.0](https://github.com/dvsa/vol-app/compare/v7.5.0...v8.0.0) (2026-06-22)


### ⚠ BREAKING CHANGES

* interop/container no longer supported

### Features

* 7293 and 7290 cd improvements ([#1529](https://github.com/dvsa/vol-app/issues/1529)) ([7874e66](https://github.com/dvsa/vol-app/commit/7874e666536c938b37a4f62dc118836764897024))
* absorb olcs-common into the vol-app repo VOL-7257 ([d6142f5](https://github.com/dvsa/vol-app/commit/d6142f5474ef13b126aef46945512d815e221076))
* absorb olcs-common into the vol-app repo VOL-7257 ([582d6ac](https://github.com/dvsa/vol-app/commit/582d6aca76cff4d083733595231466d1bcad114a))
* absorb olcs-logging into the vol-app repo VOL-7254 ([f2b2c74](https://github.com/dvsa/vol-app/commit/f2b2c74150333887f74daf276939a4341ca0d8a7))
* absorb olcs-transfer into the vol-app repo VOL-7256 ([9fef105](https://github.com/dvsa/vol-app/commit/9fef105e0d59689fe1a10bb255a5c85c4a50b462))
* absorb olcs-transfer into the vol-app repo VOL-7256 ([e5a8faf](https://github.com/dvsa/vol-app/commit/e5a8faf4fd3e956e2487d1dcbe8b2718d5c72713))
* absorb olcs-utils into the vol-app repo VOL-7255 ([72fe495](https://github.com/dvsa/vol-app/commit/72fe4957621d65ac7cda9b4b16cc1848f858acd8))
* add chrome slot fields to MasterTemplate Create/Update DTOs (VOL-7305) ([#191](https://github.com/dvsa/vol-app/issues/191)) ([923dcbc](https://github.com/dvsa/vol-app/commit/923dcbc3b48b8a46c0cef263ef0479a8ff144c1b))
* add letterTodos to LetterIssue Create/Update DTOs (VOL-7280) ([#190](https://github.com/dvsa/vol-app/issues/190)) ([a9c526e](https://github.com/dvsa/vol-app/commit/a9c526ea628713559e44576de7a0132d83e519a1))
* add permissions ([#1534](https://github.com/dvsa/vol-app/issues/1534)) ([bc435c7](https://github.com/dvsa/vol-app/commit/bc435c7e7831cf64596192e43f043574e04e8d96))
* add S3 bucket browser and S3 document store backend ([#1530](https://github.com/dvsa/vol-app/issues/1530)) ([2aa71d1](https://github.com/dvsa/vol-app/commit/2aa71d12a9e837fcc91af0ee5e407f8b1bea91b0))
* add S3 bucket browser document DTOs and routes ([#187](https://github.com/dvsa/vol-app/issues/187)) ([1140522](https://github.com/dvsa/vol-app/commit/1140522dcba46af7b6596c55687ea1fb457f0ccb))
* add S3 bucket browser feature toggle constants ([#315](https://github.com/dvsa/vol-app/issues/315)) ([0d21924](https://github.com/dvsa/vol-app/commit/0d21924a812870703a5196e0cc1104368d878a6e))
* add Template DTOs for notify md migration (VOL-7238) ([#188](https://github.com/dvsa/vol-app/issues/188)) ([32bd25b](https://github.com/dvsa/vol-app/commit/32bd25b750cacf9cc506b3449bcc4ae0d3822478))
* added 8 missing welsh translated email templates ([#1542](https://github.com/dvsa/vol-app/issues/1542)) ([ebe5674](https://github.com/dvsa/vol-app/commit/ebe5674a1b3b760ae4b1b79933219cf7c32b4097))
* added cache clear step ([#1558](https://github.com/dvsa/vol-app/issues/1558)) ([0d3b6d1](https://github.com/dvsa/vol-app/commit/0d3b6d1e9913bbb55a394df4fcf038352b21ecce))
* added impounding decision publications ([#1566](https://github.com/dvsa/vol-app/issues/1566)) ([8b8a352](https://github.com/dvsa/vol-app/commit/8b8a352e2974aae5fc8ba8ef8106cc6147f32393))
* added missing snapshot perms ([#1567](https://github.com/dvsa/vol-app/issues/1567)) ([0e96894](https://github.com/dvsa/vol-app/commit/0e96894f77cf0cf36271424e66befbe1002760b8))
* govuk notify implementation and admin cms functionality to support VO-6877 ([#1552](https://github.com/dvsa/vol-app/issues/1552)) ([1627dc4](https://github.com/dvsa/vol-app/commit/1627dc46199dd66a01475be9ceab93d327cceb5e))
* hide outstanding fees for not submitted, withdrawn and cancelled applications ([#1458](https://github.com/dvsa/vol-app/issues/1458)) ([3457983](https://github.com/dvsa/vol-app/commit/3457983eee565faf90972b1a7db163b0e0e1def7))
* ni extract docker ([#1581](https://github.com/dvsa/vol-app/issues/1581)) ([5ee0b43](https://github.com/dvsa/vol-app/commit/5ee0b430672eabb6d9dc0287ada739d89b4a35de))
* olcs-logging absorbed into the vol-app repo ([#1539](https://github.com/dvsa/vol-app/issues/1539)) ([a067833](https://github.com/dvsa/vol-app/commit/a067833acf1c4652d5ab3eca6652ed45eeb320a5))
* olcs-utils absorbed into vol-app repo VOL-7255 ([d1ce1b1](https://github.com/dvsa/vol-app/commit/d1ce1b1f08714b287e2d18dd4beecb6d35e97a7c))
* olcs-xmltools merged into main vol-app repo ([cdb4318](https://github.com/dvsa/vol-app/commit/cdb4318c39df23704b9456b1829a7ad97bed150f))
* prevent last TM letter batch failures on invalid email addresses ([#1569](https://github.com/dvsa/vol-app/issues/1569)) ([3bee5ef](https://github.com/dvsa/vol-app/commit/3bee5ef7054f66b67f0c60e06d0dba966327b7dd))
* remove dependency on the abandoned laminas-text package VOL-7348 ([#317](https://github.com/dvsa/vol-app/issues/317)) ([eb2ac35](https://github.com/dvsa/vol-app/commit/eb2ac352051532e88e40de16cd3fd5f52e02a389))
* remove laminas-config from vol-app, clean up the surrounding test VOL-6100 ([#1535](https://github.com/dvsa/vol-app/issues/1535)) ([5e749ce](https://github.com/dvsa/vol-app/commit/5e749ce6ad82294d830dee39c38f6702485e70f1))
* remove psv main occupation undertaking status changes ([#1561](https://github.com/dvsa/vol-app/issues/1561)) ([a139e69](https://github.com/dvsa/vol-app/commit/a139e69555a60711fb2b8bcc240d133c6a681752))
* upgrade GOV.UK Frontend to v6.2.0 ([#1574](https://github.com/dvsa/vol-app/issues/1574)) ([c99f213](https://github.com/dvsa/vol-app/commit/c99f213d9e18bd95a8be29eb2928de808e6b4f60))
* vol-6843 prevent uploads after submitting application ([#1513](https://github.com/dvsa/vol-app/issues/1513)) ([1d30392](https://github.com/dvsa/vol-app/commit/1d30392bcaa5e3afaa05545b4128008e44a29953))
* vol-7137 create ni extract job in batch ([#1573](https://github.com/dvsa/vol-app/issues/1573)) ([0b1a203](https://github.com/dvsa/vol-app/commit/0b1a20306d9063c6b4e4d8ee2fd8d1559768217b))


### Bug Fixes

* 7137 additional job permissions ([#1589](https://github.com/dvsa/vol-app/issues/1589)) ([8b38824](https://github.com/dvsa/vol-app/commit/8b38824179ad908425901d697cb642c01c002291))
* 7137 more permissions ([#1587](https://github.com/dvsa/vol-app/issues/1587)) ([bce48a5](https://github.com/dvsa/vol-app/commit/bce48a5d4ddb1e4572bcc595627f9fd9b6674e2f))
* 7137 use db name ([#1594](https://github.com/dvsa/vol-app/issues/1594)) ([adc855e](https://github.com/dvsa/vol-app/commit/adc855ea36eaa11a407a2f43175efc4ac19eb398))
* add improvements to ensure that assume role step will work ([#1582](https://github.com/dvsa/vol-app/issues/1582)) ([b96efb1](https://github.com/dvsa/vol-app/commit/b96efb1dc8e412f401fc44b746bba2cbda527f97))
* add permissions ([#1584](https://github.com/dvsa/vol-app/issues/1584)) ([2dc3cdd](https://github.com/dvsa/vol-app/commit/2dc3cdd204d5f0e7f0d49d7f496b477ea13e6f1e))
* add timestamp rather than date only to snapshot names, this prevents errors if run multiple times in a day ([#1579](https://github.com/dvsa/vol-app/issues/1579)) ([f606a33](https://github.com/dvsa/vol-app/commit/f606a3302a521bb282433ea800cfba81790b0176))
* address logic to handle aurora serverless ([#1591](https://github.com/dvsa/vol-app/issues/1591)) ([429cebd](https://github.com/dvsa/vol-app/commit/429cebd1738895f41adc9a5f36255ecf71ab5352))
* alter import_anondb script for aws batch and aurora ([#1572](https://github.com/dvsa/vol-app/issues/1572)) ([1062e9a](https://github.com/dvsa/vol-app/commit/1062e9a1d74f05ed54c0d15c55fb37541ba9d08f))
* anon script improvements ([#1571](https://github.com/dvsa/vol-app/issues/1571)) ([060117d](https://github.com/dvsa/vol-app/commit/060117d38ca9b5b6d80a690ece53d6b1abbd7de2))
* **api:** block unauthenticated OPERATOR_ADMIN self-registration to arbitrary org (VOL-7370) ([#1592](https://github.com/dvsa/vol-app/issues/1592)) ([1772f0b](https://github.com/dvsa/vol-app/commit/1772f0b37c7b39d1c728a7d8f59b04923ee02955))
* cli container build ([#1575](https://github.com/dvsa/vol-app/issues/1575)) ([ec88639](https://github.com/dvsa/vol-app/commit/ec88639d459d353cbe2f5c202307c44c62495c7c))
* cli container s3endpoint access ([#1577](https://github.com/dvsa/vol-app/issues/1577)) ([c272ce7](https://github.com/dvsa/vol-app/commit/c272ce7108885ade51b2141a8af085e6114b770b))
* dev and cd workflow issues ([#1540](https://github.com/dvsa/vol-app/issues/1540)) ([20326de](https://github.com/dvsa/vol-app/commit/20326defe17694007a360a0255877339de08cb1c))
* display correct restricted licence vehicle limit error message ([#313](https://github.com/dvsa/vol-app/issues/313)) ([763dcfa](https://github.com/dvsa/vol-app/commit/763dcfa2aed2d5c7d29d7eba45233a425cd413cc))
* error in testdata ([a067833](https://github.com/dvsa/vol-app/commit/a067833acf1c4652d5ab3eca6652ed45eeb320a5))
* error in testdata ([a067833](https://github.com/dvsa/vol-app/commit/a067833acf1c4652d5ab3eca6652ed45eeb320a5))
* immediate cd issues ([#1543](https://github.com/dvsa/vol-app/issues/1543)) ([1aaf350](https://github.com/dvsa/vol-app/commit/1aaf350adbc52a586938d23d8d205ae63e6a3f0a))
* increase task size ([#1557](https://github.com/dvsa/vol-app/issues/1557)) ([29d90da](https://github.com/dvsa/vol-app/commit/29d90daa7365dc2d8cc5db3c195c38222d55e87b))
* letters admin updates batch2 vol 7100 ([#1515](https://github.com/dvsa/vol-app/issues/1515)) ([a765350](https://github.com/dvsa/vol-app/commit/a765350e4ead467e82b6a3cd46377e437e51f3f8))
* letters caseworker & admin journey batch (VOL-7100) ([#1514](https://github.com/dvsa/vol-app/issues/1514)) ([bf7f9d1](https://github.com/dvsa/vol-app/commit/bf7f9d199cc37361b24301449aeb1e11f3e0055b))
* limit no proxy list ([#1578](https://github.com/dvsa/vol-app/issues/1578)) ([e38a9ec](https://github.com/dvsa/vol-app/commit/e38a9ec737877c0ee8254c40c47c9f821f94a539))
* manually force tag usage ([#1533](https://github.com/dvsa/vol-app/issues/1533)) ([62a34f0](https://github.com/dvsa/vol-app/commit/62a34f07a3cfc16eef877696e88ae9abe0b4f982))
* optimise anon scripts ([#1570](https://github.com/dvsa/vol-app/issues/1570)) ([6371f0f](https://github.com/dvsa/vol-app/commit/6371f0ff66083e2105cb58ca79f20b6080da9c0f))
* prep permissions ([#1520](https://github.com/dvsa/vol-app/issues/1520)) ([5785809](https://github.com/dvsa/vol-app/commit/578580991d0db237a2b7de6bc7b0a3287ac5e54e))
* review comment updates ([a067833](https://github.com/dvsa/vol-app/commit/a067833acf1c4652d5ab3eca6652ed45eeb320a5))
* review comment updates ([a067833](https://github.com/dvsa/vol-app/commit/a067833acf1c4652d5ab3eca6652ed45eeb320a5))
* s3assume fix ([#1586](https://github.com/dvsa/vol-app/issues/1586)) ([d948e65](https://github.com/dvsa/vol-app/commit/d948e65cb7ec0486ecabfe08888157255e8ef79b))
* skip dev on release ([#1544](https://github.com/dvsa/vol-app/issues/1544)) ([29293f5](https://github.com/dvsa/vol-app/commit/29293f58b33bd3bb0c2e721782f924e47cc041dd))
* too few files uploaded error fixed on messaging VOL-6502 ([#1528](https://github.com/dvsa/vol-app/issues/1528)) ([41c530f](https://github.com/dvsa/vol-app/commit/41c530f8ef1874d1a5deb84eff57913b1a382897))
* vol 5401 schedule 41 licence validation bug ([#319](https://github.com/dvsa/vol-app/issues/319)) ([2f754cb](https://github.com/dvsa/vol-app/commit/2f754cb2fa3a25210309fa58100c6005a0035863))
* vol 6117 restricted psv validation error message bug ([#1510](https://github.com/dvsa/vol-app/issues/1510)) ([5b6b25e](https://github.com/dvsa/vol-app/commit/5b6b25ea652f5b43f403d71beef88089a5b50f71))

## [7.5.0](https://github.com/dvsa/vol-app/compare/v7.4.1...v7.5.0) (2026-06-01)


### Features

* 7077 update populate anondb job ([#1460](https://github.com/dvsa/vol-app/issues/1460)) ([51c78d7](https://github.com/dvsa/vol-app/commit/51c78d7680356ee3b31ea0bf15fd7e5b902f8b79))
* 7078 import anondb new scripts ([#1491](https://github.com/dvsa/vol-app/issues/1491)) ([f77e638](https://github.com/dvsa/vol-app/commit/f77e63894bd377c9576768472e500000fd33ed06))
* added infra secrets ([#1465](https://github.com/dvsa/vol-app/issues/1465)) ([9e59139](https://github.com/dvsa/vol-app/commit/9e591392c4947a06bc5ba1fe3721d60ed70c88cc))
* added unit tests to prevent PTR letter generation when TM variation is under consideration ([#1505](https://github.com/dvsa/vol-app/issues/1505)) ([a8d54a7](https://github.com/dvsa/vol-app/commit/a8d54a739610730e37e4ef9e0174deca864c3ff5))
* move from laminas-log to monolog VOL-6099 ([#1453](https://github.com/dvsa/vol-app/issues/1453)) ([fe62fd1](https://github.com/dvsa/vol-app/commit/fe62fd12eadc60ed157cd71313bbb871b5e78e82))
* prevent PTR letter generation when TM variation is under consideration ([#1500](https://github.com/dvsa/vol-app/issues/1500)) ([b5043cf](https://github.com/dvsa/vol-app/commit/b5043cf40d7bc2a59fa5791b5807da8a716956b8))
* remove laminas-mvc-i18n package VOL-7235 ([#1474](https://github.com/dvsa/vol-app/issues/1474)) ([bd6791e](https://github.com/dvsa/vol-app/commit/bd6791e4adbe863ff8487834c3c6fe1e1e2ba257))
* removed dependency on laminas-mvc-plugin-prg VOL-7230 ([#1473](https://github.com/dvsa/vol-app/issues/1473)) ([3c357e8](https://github.com/dvsa/vol-app/commit/3c357e8fd53b194aa524cc78560dccbfa833ab5f))


### Bug Fixes

* add gotenberg to cd ([#1490](https://github.com/dvsa/vol-app/issues/1490)) ([618e3e3](https://github.com/dvsa/vol-app/commit/618e3e3ea7b67f78a39ad8632ab69f6b4c3cd1b7))
* bump olcs-utils to fix translator type hinting option VOL-7235 ([#1482](https://github.com/dvsa/vol-app/issues/1482)) ([af3685d](https://github.com/dvsa/vol-app/commit/af3685d699d910fc20ad4f529060da3d20487f39))
* certificate of roadworthiness VRM bug fixed VOL-5427 ([#1503](https://github.com/dvsa/vol-app/issues/1503)) ([ec2a0df](https://github.com/dvsa/vol-app/commit/ec2a0df17d347eff6c9ca5fab7bdf8de3b7fef9c))
* handle errors similarly to laminas-log but write a tag along with each error to speed up a future triage/fix ticket ([#1472](https://github.com/dvsa/vol-app/issues/1472)) ([a5c982e](https://github.com/dvsa/vol-app/commit/a5c982e0a5fe356cd072e146c77e4e2de1570a62))
* handle errors similarly to laminas-log but write a tag along with each error to speed up a future triage/fix ticket ([#1481](https://github.com/dvsa/vol-app/issues/1481)) ([8c7ebed](https://github.com/dvsa/vol-app/commit/8c7ebed0c8fcc5de5a83773b137365fd2c8ad4b9))
* increase batch container memory and allow php to use it ([#1485](https://github.com/dvsa/vol-app/issues/1485)) ([fe82728](https://github.com/dvsa/vol-app/commit/fe827284a394e10d91a914fb9a10c2d75d9d8ec9))
* move from stdout to stderr, prevents JSON responses being malformed due to erros such as deprecations VOL-6099 ([#1476](https://github.com/dvsa/vol-app/issues/1476)) ([65965bd](https://github.com/dvsa/vol-app/commit/65965bd75650d693dc98adcfd52993794b2719fd))
* move MvcTranslator registration from olcs-common to olcs-utils ([#1492](https://github.com/dvsa/vol-app/issues/1492)) ([e1da9ab](https://github.com/dvsa/vol-app/commit/e1da9abb046581210b70519b714786c9c5c5f01a))
* provider issues with batch ([#1511](https://github.com/dvsa/vol-app/issues/1511)) ([be1ec66](https://github.com/dvsa/vol-app/commit/be1ec662471736871232e64fcf7ad4e4f28dba65))
* resolve issue brought to light after replacing laminas log with monolog ([#1471](https://github.com/dvsa/vol-app/issues/1471)) ([f33c93e](https://github.com/dvsa/vol-app/commit/f33c93e669151653055254f96eb8686a093296af))
* update .gitignore trigger ([#1517](https://github.com/dvsa/vol-app/issues/1517)) ([2ae5bae](https://github.com/dvsa/vol-app/commit/2ae5baec06860e3456e8de8fb6846d2d3756dd77))
* update env ([#1509](https://github.com/dvsa/vol-app/issues/1509)) ([aa895a6](https://github.com/dvsa/vol-app/commit/aa895a6a73841455cdf48948683f30422359bc60))
* use addIndicesByName to avoid Elastica 7.2 deprecation breaking search ([#1470](https://github.com/dvsa/vol-app/issues/1470)) ([037e0b8](https://github.com/dvsa/vol-app/commit/037e0b8df817ac9197cf39dbcea67a41a862f7bd))
* various changes and fixes to make licence documents render correctly VOL-6958 ([#1462](https://github.com/dvsa/vol-app/issues/1462)) ([bfcdd82](https://github.com/dvsa/vol-app/commit/bfcdd82d55cd544d451463632549d58675964674))

## [7.4.1](https://github.com/dvsa/vol-app/compare/v7.4.0...v7.4.1) (2026-05-13)


### Bug Fixes

* swap goods vehicle working for PSV VOL-7183 ([#1459](https://github.com/dvsa/vol-app/issues/1459)) ([24d384c](https://github.com/dvsa/vol-app/commit/24d384c5a5dfee047463605bc5c2bf10f44ae6f1))

## [7.4.0](https://github.com/dvsa/vol-app/compare/v7.3.2...v7.4.0) (2026-05-11)


### Features

* 7077 populate anon modifications ([#1438](https://github.com/dvsa/vol-app/issues/1438)) ([65c3cfb](https://github.com/dvsa/vol-app/commit/65c3cfb0d253ee52043b238ee1715eabd5fd0a70))
* mandate GOV One login for Licence application and fallback to P… ([#1423](https://github.com/dvsa/vol-app/issues/1423)) ([b037c78](https://github.com/dvsa/vol-app/commit/b037c78229baa565f7743d4e12216ae4a8facf99))
* Script testing ([#1419](https://github.com/dvsa/vol-app/issues/1419)) ([0891963](https://github.com/dvsa/vol-app/commit/0891963f5cbed7c3c200a0ce51c6627c08342dc5))
* update olcscommon release version for vol-6555 ([#1454](https://github.com/dvsa/vol-app/issues/1454)) ([cd447e5](https://github.com/dvsa/vol-app/commit/cd447e5673729c07d87810e4b5324945809da653))
* vol 6958 updated wording for standard licences ([#1434](https://github.com/dvsa/vol-app/issues/1434)) ([5c25a96](https://github.com/dvsa/vol-app/commit/5c25a96e5f3eb908637ba4ec72499d903000b33a))
* vol 7183 psv review declaration ([#1443](https://github.com/dvsa/vol-app/issues/1443)) ([f2c442f](https://github.com/dvsa/vol-app/commit/f2c442fcbf76309de9da65ba2c3d1b6bf882937f))


### Bug Fixes

* 7077 populate anon perms ([#1439](https://github.com/dvsa/vol-app/issues/1439)) ([f57c6fa](https://github.com/dvsa/vol-app/commit/f57c6fad6facad4755bdb9e1915b079ac26054c0))
* 7077 populate anon update perms ([#1442](https://github.com/dvsa/vol-app/issues/1442)) ([4125af6](https://github.com/dvsa/vol-app/commit/4125af6f0c33b5d59073f3085656f0f1d6dfa5db))
* 7077 script permissions ([#1452](https://github.com/dvsa/vol-app/issues/1452)) ([94b9971](https://github.com/dvsa/vol-app/commit/94b997167ac2f41ba182bf39200bb42ad2f15a59))
* add GOVlogin for fallback as well along with print sign and return ([#1447](https://github.com/dvsa/vol-app/issues/1447)) ([f05ab94](https://github.com/dvsa/vol-app/commit/f05ab947e506ce1b685a9dc96c467be8fd3bbf5f))
* alias CourierPS to Nimbus Mono PS in gotenberg image ([#1426](https://github.com/dvsa/vol-app/issues/1426)) ([f8d7814](https://github.com/dvsa/vol-app/commit/f8d7814f2821034fb91361846ba4360d11cba323))
* data refresh visibility ([#1430](https://github.com/dvsa/vol-app/issues/1430)) ([bdf2c73](https://github.com/dvsa/vol-app/commit/bdf2c7339a3bbfc492ae4043ca6650b015474f11))
* enable contrib for gotenberg apt sources ([#1428](https://github.com/dvsa/vol-app/issues/1428)) ([3bb3f12](https://github.com/dvsa/vol-app/commit/3bb3f126896df9f00a8206a48dd11b388f64c718))
* impoundings for N&P now published correctly VOL-3820 ([#1441](https://github.com/dvsa/vol-app/issues/1441)) ([6c4d237](https://github.com/dvsa/vol-app/commit/6c4d237c07b5586e56f84c6e796ac6185a9cf9c6))
* opt-in pinned PSV and Goods disc layouts via SystemParameter toggles ([#1455](https://github.com/dvsa/vol-app/issues/1455)) ([c835678](https://github.com/dvsa/vol-app/commit/c8356789c1c102f5400d537ca61a625f53f7791a))
* rebuild CD for impoundings for N&P now published correctly VOL-3820 ([#1444](https://github.com/dvsa/vol-app/issues/1444)) ([7d91fa9](https://github.com/dvsa/vol-app/commit/7d91fa97e3aca3eada14e474022686393056ab87))
* remove validation for verify mandate when print sign and return fall back is selected VOL-6555 ([#1440](https://github.com/dvsa/vol-app/issues/1440)) ([03c392c](https://github.com/dvsa/vol-app/commit/03c392c72bfb3ff3d161de32c00ba2c15626a679))
* save messages before checking database so now present correct date in task ([#1422](https://github.com/dvsa/vol-app/issues/1422)) ([0c6030a](https://github.com/dvsa/vol-app/commit/0c6030a267722b72bdf8813d6964316156a05c3a))
* typo in base64 command ([#1446](https://github.com/dvsa/vol-app/issues/1446)) ([fc641e2](https://github.com/dvsa/vol-app/commit/fc641e2019eda19f9b10bfd0e6d35691448f8f86))
* update terraform backend ([#1436](https://github.com/dvsa/vol-app/issues/1436)) ([eada394](https://github.com/dvsa/vol-app/commit/eada39463748319f4db411c75b2432018013befc))

## [7.3.2](https://github.com/dvsa/vol-app/compare/v7.3.1...v7.3.2) (2026-04-23)


### Bug Fixes

* more specific message + don't great a task for auto granted apps VOL-5961 ([#1420](https://github.com/dvsa/vol-app/issues/1420)) ([549f429](https://github.com/dvsa/vol-app/commit/549f42948e4b260c544db096db05bf6e5adc4975))

## [7.3.1](https://github.com/dvsa/vol-app/compare/v7.3.0...v7.3.1) (2026-04-21)


### Bug Fixes

* added task exec perms for secrets ([#1411](https://github.com/dvsa/vol-app/issues/1411)) ([7ab70ef](https://github.com/dvsa/vol-app/commit/7ab70ef4bbf4f1ddaa3e7b6e7a5eb142f2d071d7))
* added welsh translations and fixed formatting issues ([#1415](https://github.com/dvsa/vol-app/issues/1415)) ([8a742a0](https://github.com/dvsa/vol-app/commit/8a742a05a0fc43f7dd2f94c922b7ef0e1a8cceac))
* consistency of full stops/semicolons - semi colon used for all bullets except the final one VOL-6979 ([#1418](https://github.com/dvsa/vol-app/issues/1418)) ([b4e5ee5](https://github.com/dvsa/vol-app/commit/b4e5ee5509a38e31f8a5a68ddc8190d18cc10df0))
* swap out errant full stop for semicolon VOL-6979 ([#1417](https://github.com/dvsa/vol-app/issues/1417)) ([5e03c8c](https://github.com/dvsa/vol-app/commit/5e03c8c702ba4bb2442d824ea05228c21701ed68))

## [7.3.0](https://github.com/dvsa/vol-app/compare/v7.2.0...v7.3.0) (2026-04-17)


### Features

* 7077 create custom cli job role ([#1386](https://github.com/dvsa/vol-app/issues/1386)) ([b6fe042](https://github.com/dvsa/vol-app/commit/b6fe0424f4d76ab32effa034a8d6bab9c8037a84))
* added delete entry history for condition and undertaking for licence ([#1401](https://github.com/dvsa/vol-app/issues/1401)) ([30975ab](https://github.com/dvsa/vol-app/commit/30975ab2f005bf2aa686d424eafad84309aa199b))
* bump functional tests ([#1392](https://github.com/dvsa/vol-app/issues/1392)) ([2ee6fe7](https://github.com/dvsa/vol-app/commit/2ee6fe72028fee23afe28415252c85d05601a31b))
* bump vol-functional tests to 4.23.0 ([#1402](https://github.com/dvsa/vol-app/issues/1402)) ([f812dbd](https://github.com/dvsa/vol-app/commit/f812dbd8e4e769ee87b15696194b56702d322f39))
* created new populate_anondb script ([#1382](https://github.com/dvsa/vol-app/issues/1382)) ([cbb08b6](https://github.com/dvsa/vol-app/commit/cbb08b6ce2944602ac1df6f27c5539885bac64f8))
* edited bookmark snippet to new standard licence conditions ([#1378](https://github.com/dvsa/vol-app/issues/1378)) ([2d33f67](https://github.com/dvsa/vol-app/commit/2d33f67c6b4fc0ba9d61fee87ac00496c7d0886f))
* vol 6979 si declaration formatting ([#1380](https://github.com/dvsa/vol-app/issues/1380)) ([e481416](https://github.com/dvsa/vol-app/commit/e481416785a6f181cf560bf4a533a9ea777bb93f))
* vol 7030 update continuation declaration wording ([#1357](https://github.com/dvsa/vol-app/issues/1357)) ([2020ea5](https://github.com/dvsa/vol-app/commit/2020ea5ff87cff572d5e436802e55214d3350d6f))
* vol 7114 dynamic wording ([#1391](https://github.com/dvsa/vol-app/issues/1391)) ([ee35eae](https://github.com/dvsa/vol-app/commit/ee35eae6363a184447fe4550f195e1716aea1922))


### Bug Fixes

* 7077 batch role ([#1395](https://github.com/dvsa/vol-app/issues/1395)) ([13f492f](https://github.com/dvsa/vol-app/commit/13f492fd5e242dad47e29ecfc612a3a87a43735b))
* 7077 cli Dockerfile aws install ([#1384](https://github.com/dvsa/vol-app/issues/1384)) ([b5549b5](https://github.com/dvsa/vol-app/commit/b5549b5e5a5442af5f9d692f3983370eeebd50b4))
* casing ([#1399](https://github.com/dvsa/vol-app/issues/1399)) ([0cfd7a4](https://github.com/dvsa/vol-app/commit/0cfd7a4599264407d2c09dd7ecba0e46afb41f80))
* ecs issue ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* new syntax ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* readd hostport ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* remove duplicate operating centre bullet from gb-sn continuation declaration ([#1390](https://github.com/dvsa/vol-app/issues/1390)) ([9359007](https://github.com/dvsa/vol-app/commit/93590071e1497991b7ac8978c2d0dbd281f0b39e))
* remove host port ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* removing custom role ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* syntax ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* syntax ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* trivy setup bug fix attempt ([#1409](https://github.com/dvsa/vol-app/issues/1409)) ([3809249](https://github.com/dvsa/vol-app/commit/38092495935acdce9fc4a1550f11a147ba809fda))
* update docker.yaml to avoid trivy setup issue ([#1404](https://github.com/dvsa/vol-app/issues/1404)) ([220d067](https://github.com/dvsa/vol-app/commit/220d0671657511dab0f1d5a4727da10a576cf9c3))
* updated ecs module syntax  ([#1397](https://github.com/dvsa/vol-app/issues/1397)) ([71573fe](https://github.com/dvsa/vol-app/commit/71573fe9774d7ef47388ec32b440d0fa0503b12f))
* vol-7060 wrap renderImage output in shppict/picprop ([#1400](https://github.com/dvsa/vol-app/issues/1400)) ([c80fb6d](https://github.com/dvsa/vol-app/commit/c80fb6db1af33f20840c4be8043dd4cf5bc73cae))

## [7.2.0](https://github.com/dvsa/vol-app/compare/v7.1.0...v7.2.0) (2026-03-31)


### Features

* bump up vol functional tests to resolve node warning ([#1374](https://github.com/dvsa/vol-app/issues/1374)) ([2e05328](https://github.com/dvsa/vol-app/commit/2e05328000ff0f11fc1fa761bcdad130cb77ba15))
* updated si declaration wording ([#1373](https://github.com/dvsa/vol-app/issues/1373)) ([8e88074](https://github.com/dvsa/vol-app/commit/8e88074725efd56026d8062c0500612ae9e5af8d))
* vol-6844 updatelasttmprocess fix taskallocation ([#1379](https://github.com/dvsa/vol-app/issues/1379)) ([6c509b6](https://github.com/dvsa/vol-app/commit/6c509b62786e2548625de07ea71937ecf86b4257))


### Bug Fixes

* local dev keys for cache encryption weren't 32 bytes - this is now enforced by the library ([#1371](https://github.com/dvsa/vol-app/issues/1371)) ([dd92f68](https://github.com/dvsa/vol-app/commit/dd92f6846c02462a9ed6aa6427f6045e16e93e28))
* move logic for period of grace question check to backend, alter logic VOL-7028 ([#1381](https://github.com/dvsa/vol-app/issues/1381)) ([701bd1e](https://github.com/dvsa/vol-app/commit/701bd1ef64b71c96bca8ccf949196d8eb8090026))

## [7.1.0](https://github.com/dvsa/vol-app/compare/v7.0.1...v7.1.0) (2026-03-25)


### Features

* added new question to external TM variation VOL-7028 ([#1362](https://github.com/dvsa/vol-app/issues/1362)) ([2ccc6d6](https://github.com/dvsa/vol-app/commit/2ccc6d67fb6aa2944c343c9505d9ff5bb961c48f))
* added new transxchange schema files in prep for supporting new version ([#1365](https://github.com/dvsa/vol-app/issues/1365)) ([95753a5](https://github.com/dvsa/vol-app/commit/95753a5eda0e29864bdd53aa06e5ba8bbf17f376))
* admin letter assemble sections/order work and some bugfixes ([#1356](https://github.com/dvsa/vol-app/issues/1356)) ([5bad035](https://github.com/dvsa/vol-app/commit/5bad035bb41abe389c4825eab106189adb90a3dc))
* bring updated review declaration into vol-app VOL-6979 ([#1341](https://github.com/dvsa/vol-app/issues/1341)) ([6e078fd](https://github.com/dvsa/vol-app/commit/6e078fde07470b75421520d7daffa5eb76a6f2ca))
* cache encryption, swap abandoned laminas-crypt for paragonie/halite VOL-6097 ([#1366](https://github.com/dvsa/vol-app/issues/1366)) ([5894b64](https://github.com/dvsa/vol-app/commit/5894b64b7901f4fd5ed2ea11db13b815336ed175))
* letter todo admin UI ([#1354](https://github.com/dvsa/vol-app/issues/1354)) ([2067d38](https://github.com/dvsa/vol-app/commit/2067d384ecea48d33f5eba2c48f99bf1eda64774))
* upgrade liquibase to 5.0.2, mysql connector to 9.6 VOL-6940 ([#1340](https://github.com/dvsa/vol-app/issues/1340)) ([0d0c939](https://github.com/dvsa/vol-app/commit/0d0c93967b3c645605998f366498a3d28323e2bc))
* upgrade to govuk frontend v6 VOL-6948 ([#1326](https://github.com/dvsa/vol-app/issues/1326)) ([40b0ca2](https://github.com/dvsa/vol-app/commit/40b0ca2ce74130909d85cf3a7fe4216766c880fd))
* vol 5961 remove operating centres ([#1304](https://github.com/dvsa/vol-app/issues/1304)) ([c06114f](https://github.com/dvsa/vol-app/commit/c06114f13af5a0bdd5599d1b1cc8cdf782377b27))
* vol 6562 remove continuation reminder letter queue job ([#1337](https://github.com/dvsa/vol-app/issues/1337)) ([2c696a1](https://github.com/dvsa/vol-app/commit/2c696a1b34f5f7e5525424c856e49df8d25b200b))
* vol 6902 fix ni compliance batch ([#1334](https://github.com/dvsa/vol-app/issues/1334)) ([3118999](https://github.com/dvsa/vol-app/commit/311899934e594036d7cbee4ca52158200d85e490))
* vol 6979 update declaration ([#1339](https://github.com/dvsa/vol-app/issues/1339)) ([0123e5a](https://github.com/dvsa/vol-app/commit/0123e5aa575138f898aa98e83175779f6f1cbcca))
* vol 6979 update declaration ([#1351](https://github.com/dvsa/vol-app/issues/1351)) ([dd46b22](https://github.com/dvsa/vol-app/commit/dd46b228a9f346b0aacc7198f2211619dd17f95b))
* vol6844 update last TM process ([#1338](https://github.com/dvsa/vol-app/issues/1338)) ([d45d9e6](https://github.com/dvsa/vol-app/commit/d45d9e66f39c9019c936077694fb6d4a4373108c))


### Bug Fixes

* add ERRU 3.5 support with SSM-driven version and XSD validation ([#1348](https://github.com/dvsa/vol-app/issues/1348)) ([b4b000b](https://github.com/dvsa/vol-app/commit/b4b000b96b8c21b74d658198bbc65f052c2aaf74))
* cache clear workflow json ([#1360](https://github.com/dvsa/vol-app/issues/1360)) ([c3fbf7d](https://github.com/dvsa/vol-app/commit/c3fbf7d852d2fa4c2ae0bf8eeb662958bb1d27b0))
* clear cache workflow edit ([#1359](https://github.com/dvsa/vol-app/issues/1359)) ([45c77f9](https://github.com/dvsa/vol-app/commit/45c77f93c34194f20e0106ee2dd39a5563211b0e))
* create new tags to rerun cd ([#1344](https://github.com/dvsa/vol-app/issues/1344)) ([0133a1f](https://github.com/dvsa/vol-app/commit/0133a1f5873ee8394e52e54cf65bb85b24f2a2b2))
* filter Article 6 legislation from TM case dropdowns and add Sch.3 replacement ([#1369](https://github.com/dvsa/vol-app/issues/1369)) ([1cc3d7a](https://github.com/dvsa/vol-app/commit/1cc3d7a8158b66a27fa503178f13633b1e4d6a26))
* increase timeout and docker image cleanup ([#1346](https://github.com/dvsa/vol-app/issues/1346)) ([8ce3302](https://github.com/dvsa/vol-app/commit/8ce330280d0e503659b58d774427b2cdc496d51c))
* output JSON array elements in cache-clear workflow container-overrides ([#1335](https://github.com/dvsa/vol-app/issues/1335)) ([3f03a74](https://github.com/dvsa/vol-app/commit/3f03a742e5f626cce0d54fd4d942d96ac45f45de))
* resolve entity generator issue which ordered relationship incorrectly for operating centres/opposition ([#1367](https://github.com/dvsa/vol-app/issues/1367)) ([436d69e](https://github.com/dvsa/vol-app/commit/436d69e032f052e2635aac62cf0f8894d29b328d))
* trigger cd run ([#1347](https://github.com/dvsa/vol-app/issues/1347)) ([d63827a](https://github.com/dvsa/vol-app/commit/d63827a9714e6aed8bc92503674573affcfd54de))

## [7.0.1](https://github.com/dvsa/vol-app/compare/v7.0.0...v7.0.1) (2026-03-02)


### Bug Fixes

* update .gitignore trigger ([#1332](https://github.com/dvsa/vol-app/issues/1332)) ([2de69d8](https://github.com/dvsa/vol-app/commit/2de69d81c06fefc2f5183889c189be0369c4c34b))

## [7.0.0](https://github.com/dvsa/vol-app/compare/v6.10.2...v7.0.0) (2026-02-27)


### ⚠ BREAKING CHANGES

* upgrade to PHP 8.3 and PHPUnit 12, fix all risky/skipped tests and all deprecations ([#1319](https://github.com/dvsa/vol-app/issues/1319))

### Features

* 6903 install jq and add symlinks to cli image ([#1317](https://github.com/dvsa/vol-app/issues/1317)) ([4614e9c](https://github.com/dvsa/vol-app/commit/4614e9c201b5491fd64609b81094b260e6c045c2))
* add missing fonts to containers and custom Gotenberg image ([#1324](https://github.com/dvsa/vol-app/issues/1324)) ([59afef5](https://github.com/dvsa/vol-app/commit/59afef524e887efe50b361f23c04b702421aa817))
* bump olcs-common to bring in new accessibility statement ([#1325](https://github.com/dvsa/vol-app/issues/1325)) ([d093432](https://github.com/dvsa/vol-app/commit/d09343222f36049262f055e0bcc87a5eae68e30a))
* bump up VFT version ([#1328](https://github.com/dvsa/vol-app/issues/1328)) ([f4ce0e3](https://github.com/dvsa/vol-app/commit/f4ce0e3d1b315cdcf510ceb5307221951e32b145))
* letter edit functionality ([#1309](https://github.com/dvsa/vol-app/issues/1309)) ([d8c8b56](https://github.com/dvsa/vol-app/commit/d8c8b56babb7c0c7e78fbdf17d2c301523b1126c))
* send letter and Letter Appendix/Attachment work ([#1315](https://github.com/dvsa/vol-app/issues/1315)) ([a18a98b](https://github.com/dvsa/vol-app/commit/a18a98b6b9a2a17244aee5ed9025504e47d7e11d))
* upgrade to PHP 8.3 and PHPUnit 12, fix all risky/skipped tests and all deprecations ([#1319](https://github.com/dvsa/vol-app/issues/1319)) ([c674493](https://github.com/dvsa/vol-app/commit/c67449347cbfe9af3aa9f9340458047a8d64d3fc))
* vol5958 addchangehistoryentries ([#1297](https://github.com/dvsa/vol-app/issues/1297)) ([f98a04a](https://github.com/dvsa/vol-app/commit/f98a04ae9fffa1ec65b016b5639548da66118022))


### Bug Fixes

* bump common version for appenix categories ([#1318](https://github.com/dvsa/vol-app/issues/1318)) ([a87477a](https://github.com/dvsa/vol-app/commit/a87477ab8a62444986c47d8d56ff64395fe4dca0))
* ni-compliance script path typo ([#1316](https://github.com/dvsa/vol-app/issues/1316)) ([11ced88](https://github.com/dvsa/vol-app/commit/11ced882a488dd9af32b2b19f398eaf1aad281c7))
* resolve entity generator issue which caused bad annotations for … ([#1323](https://github.com/dvsa/vol-app/issues/1323)) ([4903b65](https://github.com/dvsa/vol-app/commit/4903b65ee36150a68d696a29788312e0b79b54ca))
* vol 7006 messaging task date bug ([#1322](https://github.com/dvsa/vol-app/issues/1322)) ([36a6459](https://github.com/dvsa/vol-app/commit/36a6459c00dbe7f85f4bc347f6efaaba7a318401))

## [6.10.2](https://github.com/dvsa/vol-app/compare/v6.10.1...v6.10.2) (2026-02-03)


### Bug Fixes

* alter country codes VOL uses to match what INR/EU expects ([#1300](https://github.com/dvsa/vol-app/issues/1300)) ([89be824](https://github.com/dvsa/vol-app/commit/89be824b5339d256f838595085fbaa9aeef012c2))
* bump php memory limit to 2G ([#1302](https://github.com/dvsa/vol-app/issues/1302)) ([f584186](https://github.com/dvsa/vol-app/commit/f5841864458659cabe2483294077cdf3d1cfef9c))
* correct documentation deploy artifact path ([#1303](https://github.com/dvsa/vol-app/issues/1303)) ([53e1400](https://github.com/dvsa/vol-app/commit/53e1400af807b899196964dca1c2aad08918eca0))
* operating centre advert details can now be uploaded for under consideration app VOL-6998 ([#1305](https://github.com/dvsa/vol-app/issues/1305)) ([f719d3e](https://github.com/dvsa/vol-app/commit/f719d3e558b701807395785825bbe324135e9884))
* prep smoke ([#1298](https://github.com/dvsa/vol-app/issues/1298)) ([f0ab06c](https://github.com/dvsa/vol-app/commit/f0ab06c7122b14adbb4ad06a3128f8d09e91941d))

## [6.10.1](https://github.com/dvsa/vol-app/compare/v6.10.0...v6.10.1) (2026-01-27)


### Bug Fixes

* disable accessibility to continue pipeline to prod acct ([#1295](https://github.com/dvsa/vol-app/issues/1295)) ([0302c2b](https://github.com/dvsa/vol-app/commit/0302c2bba62aa27f88aa80b748d416050d273d7d))

## [6.10.0](https://github.com/dvsa/vol-app/compare/v6.9.0...v6.10.0) (2026-01-27)


### Features

* add section to show how run in container ([#1211](https://github.com/dvsa/vol-app/issues/1211)) ([e53c788](https://github.com/dvsa/vol-app/commit/e53c78870058c0fdd453216645dec1b6fb47f909))
* add skeleton HTML template for letters ([#1254](https://github.com/dvsa/vol-app/issues/1254)) ([08dd057](https://github.com/dvsa/vol-app/commit/08dd057c2ca77fceb50cb97ac7672836c74680e9))
* all si penalties must be replied to before msi response sent VOL-6105 ([#1287](https://github.com/dvsa/vol-app/issues/1287)) ([669af00](https://github.com/dvsa/vol-app/commit/669af007c80a697866788c31b79e4486904ecf33))
* bump up vol-functional-tests ([#1266](https://github.com/dvsa/vol-app/issues/1266)) ([85fd854](https://github.com/dvsa/vol-app/commit/85fd8541b1ae8cd727cf2c6e2fa673473652e821))
* bump up vol-functional-tests ([#1290](https://github.com/dvsa/vol-app/issues/1290)) ([7a40fc5](https://github.com/dvsa/vol-app/commit/7a40fc5af8079ba29f766e4baf96aeae6855de8e))
* cache clear cli command and workflow step ([#1239](https://github.com/dvsa/vol-app/issues/1239)) ([1e51c4d](https://github.com/dvsa/vol-app/commit/1e51c4d8b06d8a2183420db96ee3263a9932f655))
* create 2 new required vol-grabs and integrate grab parser ([#1288](https://github.com/dvsa/vol-app/issues/1288)) ([ebeafdd](https://github.com/dvsa/vol-app/commit/ebeafdd7492db193abbb66dfe9ede2f14714685e))
* filter advert documents by current application ([#1250](https://github.com/dvsa/vol-app/issues/1250)) ([7eab2af](https://github.com/dvsa/vol-app/commit/7eab2afbcd4807efad4644ab8d2a2fde63c795cc))
* implement accessibility tests into the workflow ([#1272](https://github.com/dvsa/vol-app/issues/1272)) ([e942da5](https://github.com/dvsa/vol-app/commit/e942da57edc30865dd92ba0661a6c7d8f99ef2ef))
* letter instance builder ([#1251](https://github.com/dvsa/vol-app/issues/1251)) ([def999e](https://github.com/dvsa/vol-app/commit/def999eca91da5300bd1095d4c66145a75827ac5))
* letters for NI no longer include phone number VOL-6323 ([#1256](https://github.com/dvsa/vol-app/issues/1256)) ([adc2590](https://github.com/dvsa/vol-app/commit/adc259063529b47626da85778e81804e7a997113))
* process TM repute check XML, save HTML snapshot VOL-5839 ([#1293](https://github.com/dvsa/vol-app/issues/1293)) ([f43d2fc](https://github.com/dvsa/vol-app/commit/f43d2fc6978c590e2ab257cea84de8e080d9308d))
* release to change pass rate ([#1291](https://github.com/dvsa/vol-app/issues/1291)) ([0d78937](https://github.com/dvsa/vol-app/commit/0d789370859bc7ec306832bc092c6e4894ec988a))
* remove old check repute url, replace with request to INR VOL-5804 ([#681](https://github.com/dvsa/vol-app/issues/681)) ([96eaabd](https://github.com/dvsa/vol-app/commit/96eaabdf45c2bfa8049a2b7f1f936b7ae4e89561))
* replace laminas/mail with symfony/mailer ([#1216](https://github.com/dvsa/vol-app/issues/1216)) ([ff575d1](https://github.com/dvsa/vol-app/commit/ff575d1ac55130d62cb7d30bc58dd1ba9d3aaeb5))
* section renderer framework, supports letter preview and send functionality ([#1261](https://github.com/dvsa/vol-app/issues/1261)) ([9cb14cc](https://github.com/dvsa/vol-app/commit/9cb14cc5e349d76f96e69630d338000deef9e5a5))
* send Grant Fee Id to redirect user to payment page when applica… ([#1264](https://github.com/dvsa/vol-app/issues/1264)) ([4539567](https://github.com/dvsa/vol-app/commit/4539567b0d69971bc01ffb0e16949e3391903f7a))
* upgrade Doctrine ORM module  vol-6644 ([#1276](https://github.com/dvsa/vol-app/issues/1276)) ([f764842](https://github.com/dvsa/vol-app/commit/f7648422b21e61fd5d69234a6942fb7623c41319))
* use versioning for functional tests ([#1262](https://github.com/dvsa/vol-app/issues/1262)) ([3c9846a](https://github.com/dvsa/vol-app/commit/3c9846a8cccf772d8296dc60916932a26341df68))


### Bug Fixes

* indentation ([#1273](https://github.com/dvsa/vol-app/issues/1273)) ([1d146b1](https://github.com/dvsa/vol-app/commit/1d146b13b6bfaa34e7716dae653e1d112e38fed7))
* indentation ([#1274](https://github.com/dvsa/vol-app/issues/1274)) ([68214f7](https://github.com/dvsa/vol-app/commit/68214f7e17746f2c08f0e202fcb0db14af72186b))
* op centre ad upload fixes vol 6575 ([#1257](https://github.com/dvsa/vol-app/issues/1257)) ([6d7eb12](https://github.com/dvsa/vol-app/commit/6d7eb12269f8d0b4f9dc9970d23091bcf3f32415))
* remove some old dev keys from config files (overidden by AWS secrets in all envs) ([38ee5c6](https://github.com/dvsa/vol-app/commit/38ee5c6417bf52a69591e694892d951558b9ccee))
* resolve some security alerts ([#1268](https://github.com/dvsa/vol-app/issues/1268)) ([38ee5c6](https://github.com/dvsa/vol-app/commit/38ee5c6417bf52a69591e694892d951558b9ccee))
* sort the list with two coloumns sectionCode and description VOL-6852 ([#1265](https://github.com/dvsa/vol-app/issues/1265)) ([e3a0a70](https://github.com/dvsa/vol-app/commit/e3a0a70d4ddc8c1147d0f0367c0e335a986f5f9a))
* update mail config to remove deprecated MultiTransport and support for non-ecs mail config ([#1255](https://github.com/dvsa/vol-app/issues/1255)) ([5facf41](https://github.com/dvsa/vol-app/commit/5facf41f108889bfef2250e49c1ffabedce59955))
* update refresh script to sync nonprod webdav signing key, and update local ldap secret length to be sufficient for new php-jwt library signing minimum length ([#1275](https://github.com/dvsa/vol-app/issues/1275)) ([ae299e5](https://github.com/dvsa/vol-app/commit/ae299e5035d8bb35ee744cc1d46a8054144d5bfe))
* upgrade @editorjs/editorjs from 2.30.8 to 2.31.0 ([#1282](https://github.com/dvsa/vol-app/issues/1282)) ([c08868d](https://github.com/dvsa/vol-app/commit/c08868dc9ee46f6d7a647e99e692e358f838f829))
* use Logo from Content Management System for letters ([38ee5c6](https://github.com/dvsa/vol-app/commit/38ee5c6417bf52a69591e694892d951558b9ccee))
* use Logo from Content Management System for letters ([#1267](https://github.com/dvsa/vol-app/issues/1267)) ([233c35a](https://github.com/dvsa/vol-app/commit/233c35ae2a52cbde9447507e3436f86914de30d0))
* website/package.json & website/package-lock.json to reduce vulnerabilities ([#1147](https://github.com/dvsa/vol-app/issues/1147)) ([f938832](https://github.com/dvsa/vol-app/commit/f9388322eddb8949fc4a9bbd0073442d9fd2f073))

## [6.9.0](https://github.com/dvsa/vol-app/compare/v6.8.0...v6.9.0) (2025-11-28)


### Features

* bus reg documents page now shows only docs for that bus reg by default VOL-6842 ([#1244](https://github.com/dvsa/vol-app/issues/1244)) ([fd83124](https://github.com/dvsa/vol-app/commit/fd831244184f706fce666231742dfdfeecf368be))
* single task created for EBSR (unless map fails) VOL-6359 ([#1249](https://github.com/dvsa/vol-app/issues/1249)) ([09a7144](https://github.com/dvsa/vol-app/commit/09a7144efa0bfc01593f0642912d6491b87c9e5c))


### Bug Fixes

* documents can now be deleted directly from a bus registration record ([#1243](https://github.com/dvsa/vol-app/issues/1243)) ([be45777](https://github.com/dvsa/vol-app/commit/be45777199471fa1273887b6d5cf5ea525fd5a82))

## [6.8.0](https://github.com/dvsa/vol-app/compare/v6.7.0...v6.8.0) (2025-11-17)


### Features

* add new bus legislation VOL-6490 ([#1236](https://github.com/dvsa/vol-app/issues/1236)) ([7cdb017](https://github.com/dvsa/vol-app/commit/7cdb017acc04bcedb207df5e082740dda8b9e03d))


### Bug Fixes

* applied to PI field now saves correctly VOL-6834 ([#1238](https://github.com/dvsa/vol-app/issues/1238)) ([e9349cf](https://github.com/dvsa/vol-app/commit/e9349cf4d4604b23326c9c110dc447435c18f119))

## [6.7.0](https://github.com/dvsa/vol-app/compare/v6.6.0...v6.7.0) (2025-11-12)


### Features

* enhance existing Parser service to support replacing tokens in … ([#1229](https://github.com/dvsa/vol-app/issues/1229)) ([51174ea](https://github.com/dvsa/vol-app/commit/51174eacf2d0fd6c4a249a6249532701582d2d9d))
* upgrade govuk frontend to 5.10.0 ([#1230](https://github.com/dvsa/vol-app/issues/1230)) ([1cc0179](https://github.com/dvsa/vol-app/commit/1cc017963105d8b7289858994e3b7e90790dd162))


### Bug Fixes

* added depends on ([#1233](https://github.com/dvsa/vol-app/issues/1233)) ([862b553](https://github.com/dvsa/vol-app/commit/862b5531e60f32338a81c04df235a8dafb9c9033))
* honor field type overrides from EntityConfig ([#1234](https://github.com/dvsa/vol-app/issues/1234)) ([9d8d190](https://github.com/dvsa/vol-app/commit/9d8d1902fef10880ded1314a0bb9f2f91aea7807))
* resolve issue with Array appearing in route descriptions of TXC imported bus regs ([#1231](https://github.com/dvsa/vol-app/issues/1231)) ([a45ed5d](https://github.com/dvsa/vol-app/commit/a45ed5db981270159c56e271577b1bce7b561d16))

## [6.6.0](https://github.com/dvsa/vol-app/compare/v6.5.2...v6.6.0) (2025-11-07)


### Features

* add Permits SQL SP runner as a batch command ([#1196](https://github.com/dvsa/vol-app/issues/1196)) ([508d007](https://github.com/dvsa/vol-app/commit/508d007e7e6f477b67fafd5aaea378080784866f))
* add tc data gov uk export jobs ([#1220](https://github.com/dvsa/vol-app/issues/1220)) ([64acbce](https://github.com/dvsa/vol-app/commit/64acbcee11ffaf80e162270971466b271a513135))
* initial basic admin ui, entities, repos etc for new schema ([#1053](https://github.com/dvsa/vol-app/issues/1053)) ([289cf32](https://github.com/dvsa/vol-app/commit/289cf3254cc004118d905f69a2bc5e07a450502c))
* initial caseworker branch-point UI changes ([#1209](https://github.com/dvsa/vol-app/issues/1209)) ([c625931](https://github.com/dvsa/vol-app/commit/c62593118eb27e4e31f5445ec3ec0875056b629a))
* introduce local-setup secret and param aws sync ([#1198](https://github.com/dvsa/vol-app/issues/1198)) ([9b6d48c](https://github.com/dvsa/vol-app/commit/9b6d48cf7ad551a461d9a2c78948b756f4d87b53))
* laminas cli script based on old AlignEntitiesToSchema script to… ([#961](https://github.com/dvsa/vol-app/issues/961)) ([af64e15](https://github.com/dvsa/vol-app/commit/af64e1576cd2db494b18467f26bf00b2c3547497))
* move to bitnamilegacy/openldap VOL-6796 ([#1221](https://github.com/dvsa/vol-app/issues/1221)) ([bf99b4e](https://github.com/dvsa/vol-app/commit/bf99b4e6f6e35831410a553ba5678e6570c4a95b))
* refactor cd pipeline for clarity and for better concurrency ([#1139](https://github.com/dvsa/vol-app/issues/1139)) ([ad217ae](https://github.com/dvsa/vol-app/commit/ad217ae337935ae41e50100851164a3cb83b3b4d))
* run batch job test on nonprod ([#1189](https://github.com/dvsa/vol-app/issues/1189)) ([8cf7289](https://github.com/dvsa/vol-app/commit/8cf728917b404c459e2bfb441f472ac7289d1330))
* upgrade to phpseclib3, alter digital signature encryption to be backward compatible ([#1195](https://github.com/dvsa/vol-app/issues/1195)) ([3c3aba1](https://github.com/dvsa/vol-app/commit/3c3aba1a7c40895d209b74b39b55418040b9d0f8))


### Bug Fixes

* add aws batch job which QA can submit on demand, or from vft pipeline ([#1200](https://github.com/dvsa/vol-app/issues/1200)) ([2e8ded4](https://github.com/dvsa/vol-app/commit/2e8ded459256c6f7c4da065904dc153639a70bd8))
* add pdf convertor to prod ([#1225](https://github.com/dvsa/vol-app/issues/1225)) ([a887337](https://github.com/dvsa/vol-app/commit/a8873375a98b6217f1579ca3e230006c2cd26994))
* add PiSla namespace config  ([#1167](https://github.com/dvsa/vol-app/issues/1167)) ([78c2b12](https://github.com/dvsa/vol-app/commit/78c2b12ac59aac4d559eecb9dcc0bf6dd8f857e6))
* add poppler-utils to cli container ([#1202](https://github.com/dvsa/vol-app/issues/1202)) ([6ebbc32](https://github.com/dvsa/vol-app/commit/6ebbc32e7ab07482b1806b9219cf260075ad96c2))
* added batch test perms ([#1175](https://github.com/dvsa/vol-app/issues/1175)) ([4ff4aa0](https://github.com/dvsa/vol-app/commit/4ff4aa0deb0de3ab25b54303d2fffc520276dc35))
* added etl_ref for liquibase ([#1178](https://github.com/dvsa/vol-app/issues/1178)) ([16e061d](https://github.com/dvsa/vol-app/commit/16e061d9f03db612767bced928950e2e8223546c))
* added workflow perms ([#1174](https://github.com/dvsa/vol-app/issues/1174)) ([4b33da7](https://github.com/dvsa/vol-app/commit/4b33da7a06c9d84af9203765e55d3782d97795f3))
* bump all apps for ecr push and build ([#1184](https://github.com/dvsa/vol-app/issues/1184)) ([5f2ff58](https://github.com/dvsa/vol-app/commit/5f2ff5888c49df01081238e25198196fcb903815))
* configure supervisord to restart failed clam daemon ([#1207](https://github.com/dvsa/vol-app/issues/1207)) ([4ef221d](https://github.com/dvsa/vol-app/commit/4ef221d17e1b2f4590cc959628be2964a3ce0616))
* deploy and test fixes ([#1172](https://github.com/dvsa/vol-app/issues/1172)) ([4f92bad](https://github.com/dvsa/vol-app/commit/4f92badc6422f723fd2ea609fa588e86fcd55b94))
* digital signature encryption now backward compatible with phpseclib2 VOL-6634 ([#1226](https://github.com/dvsa/vol-app/issues/1226)) ([be5fc50](https://github.com/dvsa/vol-app/commit/be5fc50536e46bad8a59e75f9413635cca8bb9d2))
* etf ref ([#1179](https://github.com/dvsa/vol-app/issues/1179)) ([51a7bfc](https://github.com/dvsa/vol-app/commit/51a7bfcc67b3aee42c6b9fdaa0b33662539a45fc))
* exclude dev from rollback - it should remain broken for debug/diag ([#1181](https://github.com/dvsa/vol-app/issues/1181)) ([9dbef90](https://github.com/dvsa/vol-app/commit/9dbef9027e857145d55f1802a87a510f7997aa40))
* file ref ([#1173](https://github.com/dvsa/vol-app/issues/1173)) ([a7c5dbe](https://github.com/dvsa/vol-app/commit/a7c5dbe300889a6ed92c072c0d7d16dbee480e9f))
* fixes annotation properties the generator missed ([#1162](https://github.com/dvsa/vol-app/issues/1162)) ([6a7a27e](https://github.com/dvsa/vol-app/commit/6a7a27e6db9a47a0eb283b33f31d36337a42a54e))
* honor EntityConfig param name overides ([#1164](https://github.com/dvsa/vol-app/issues/1164)) ([8b9b4c2](https://github.com/dvsa/vol-app/commit/8b9b4c2756f1a36d751b69811f42fed888aea187))
* incorrect group permissions ([#1186](https://github.com/dvsa/vol-app/issues/1186)) ([7c3b84b](https://github.com/dvsa/vol-app/commit/7c3b84bef81834ce83485640d8bc0531038f51bb))
* modify deploy and test conditionals ([#1177](https://github.com/dvsa/vol-app/issues/1177)) ([fbc115c](https://github.com/dvsa/vol-app/commit/fbc115c38e6d96610c9c45c69131f68d135df290))
* modify job names ([#1183](https://github.com/dvsa/vol-app/issues/1183)) ([719cbb9](https://github.com/dvsa/vol-app/commit/719cbb9ae2492dff6c057e4a22d52e1e9c73c125))
* passing in secret to workflow ([#1180](https://github.com/dvsa/vol-app/issues/1180)) ([aaf30d8](https://github.com/dvsa/vol-app/commit/aaf30d84018fe0ab2576296fcfb098b4ec5d96a6))
* permits reset scripts vol 6734 ([#1197](https://github.com/dvsa/vol-app/issues/1197)) ([a5f477e](https://github.com/dvsa/vol-app/commit/a5f477e132db5d86b262f8c364972720f34473f7))
* Remove workflow level concurrency ([#1201](https://github.com/dvsa/vol-app/issues/1201)) ([15ae648](https://github.com/dvsa/vol-app/commit/15ae648abbbb555d55db5e4d4d2ac0248647f45b))
* removed obsolete Verify config and some remaining code VOL-4379 ([#1185](https://github.com/dvsa/vol-app/issues/1185)) ([34512ad](https://github.com/dvsa/vol-app/commit/34512add762acbddbc39f38a6acd334237980dbe))
* right param in the right place now ([#1199](https://github.com/dvsa/vol-app/issues/1199)) ([d430e85](https://github.com/dvsa/vol-app/commit/d430e8559607ef50f6ed932f223dbf80d18df57a))
* sas-mi-extract script changes  ([#1191](https://github.com/dvsa/vol-app/issues/1191)) ([33b6f16](https://github.com/dvsa/vol-app/commit/33b6f165c3c2c8085eacc5ab1c3586dce53f0f3c))
* Stop using send_all_mail_to param in nonprod ([#1194](https://github.com/dvsa/vol-app/issues/1194)) ([293a5b9](https://github.com/dvsa/vol-app/commit/293a5b91dfbf832205652fea6364cb0caa45f388))
* test concurrency ([#1204](https://github.com/dvsa/vol-app/issues/1204)) ([9d6d738](https://github.com/dvsa/vol-app/commit/9d6d738654dc5d4f10268a20bfd99f46f2b71d3b))
* update .gitignore for cd run ([#1182](https://github.com/dvsa/vol-app/issues/1182)) ([7659aed](https://github.com/dvsa/vol-app/commit/7659aedce505e35b1ba146399b0495981cabac8f))
* update time on VOL messaging conversation snapshots ([#1169](https://github.com/dvsa/vol-app/issues/1169)) ([a6a3ece](https://github.com/dvsa/vol-app/commit/a6a3ece2541a7537eb52555065610cea02bfd877))
* workflow ([#1171](https://github.com/dvsa/vol-app/issues/1171)) ([37c9c4f](https://github.com/dvsa/vol-app/commit/37c9c4fe9318bb26263226743246cc9cc1fbc227))

## [6.5.2](https://github.com/dvsa/vol-app/compare/v6.5.1...v6.5.2) (2025-10-02)


### Bug Fixes

* retrigger cd after vft prep fail ([#1157](https://github.com/dvsa/vol-app/issues/1157)) ([35adb2f](https://github.com/dvsa/vol-app/commit/35adb2f483593826a34c7b72bb249bfbe7f54e62))

## [6.5.1](https://github.com/dvsa/vol-app/compare/v6.5.0...v6.5.1) (2025-10-02)


### Bug Fixes

* install bash on cli ([#1152](https://github.com/dvsa/vol-app/issues/1152)) ([c3896c0](https://github.com/dvsa/vol-app/commit/c3896c05e5d2cb4cff7bdb9f5ff398dc3458dde6))
* print css link redirect to cdn ([#1154](https://github.com/dvsa/vol-app/issues/1154)) ([c21cd33](https://github.com/dvsa/vol-app/commit/c21cd33fca9c4056ef7593601ccdfcfefb83fc79))

## [6.5.0](https://github.com/dvsa/vol-app/compare/v6.4.0...v6.5.0) (2025-09-29)


### Features

* implement SLA Exception feature for Public Inquiries ([#1113](https://github.com/dvsa/vol-app/issues/1113)) ([2d25946](https://github.com/dvsa/vol-app/commit/2d2594686051635c3af7d6f2624ba42d8133fcff))
* updated Internal heading to read VOL instead of OLCS - VOL-6593 ([#1138](https://github.com/dvsa/vol-app/issues/1138)) ([fa9df45](https://github.com/dvsa/vol-app/commit/fa9df458026c6837034e1e392d5420b63ce16e77))
* vol-6098 re-merge remove usage of laminas-json replace with native php ([#1132](https://github.com/dvsa/vol-app/issues/1132)) ([577b02f](https://github.com/dvsa/vol-app/commit/577b02fc5d11a98a2e86a9a242f6a0df2b82e9c5))
* vol-6589 store TransXChange schema version from xml on ebsr submission ([#1135](https://github.com/dvsa/vol-app/issues/1135)) ([5412f0f](https://github.com/dvsa/vol-app/commit/5412f0f480052e037adfa8fa4b24777a9a12fbd8))


### Bug Fixes

* add redirect to CDN for old static assset requests, to resolve html snapshot rendering issues ([#1141](https://github.com/dvsa/vol-app/issues/1141)) ([59f363c](https://github.com/dvsa/vol-app/commit/59f363cad5da07979fbca33b70d983c5d751f70b))
* add sas extract shedule ([#1134](https://github.com/dvsa/vol-app/issues/1134)) ([7c79700](https://github.com/dvsa/vol-app/commit/7c79700a92f9eb2945e7e76c27e0c8a1e622a73d))
* continuations missing condition or undertaking info, now display correctly VOL-6569 ([#1137](https://github.com/dvsa/vol-app/issues/1137)) ([ab66cc6](https://github.com/dvsa/vol-app/commit/ab66cc66ec562518df22e26b78d84eaf1cb80d73))
* eager load pi, pislaexception, createdby, contactdetails, person ([#1142](https://github.com/dvsa/vol-app/issues/1142)) ([919d378](https://github.com/dvsa/vol-app/commit/919d3786bd4bd0998c152e3a8479bd332490e028))
* ensure all editorJS blocks have spellcheck=true attr set to ensu… ([#1131](https://github.com/dvsa/vol-app/issues/1131)) ([0002020](https://github.com/dvsa/vol-app/commit/00020204d8cee42d002ca87b0be452eef4973e44))
* pi sla exception created by correctly loads other users ([#1143](https://github.com/dvsa/vol-app/issues/1143)) ([fe7bf5c](https://github.com/dvsa/vol-app/commit/fe7bf5c2f34804a5c9ebacff830bbcd7151751f8))
* revert operating centre document fix ([#1149](https://github.com/dvsa/vol-app/issues/1149)) ([93960ff](https://github.com/dvsa/vol-app/commit/93960ff2693987203ae7bb7d1fb5c4c0a881b876))
* transxchange schema version now saved correctly for successful EBSRs VOL-6589 ([#1148](https://github.com/dvsa/vol-app/issues/1148)) ([36cdb46](https://github.com/dvsa/vol-app/commit/36cdb46afd3799b82037e390ca4a8c9b71b2617c))
* trigger deploy and extend nonprod batch job schedule a bit ([#1150](https://github.com/dvsa/vol-app/issues/1150)) ([4f005b6](https://github.com/dvsa/vol-app/commit/4f005b655b2f67bae7d30bcc39f94fe52798273b))

## [6.4.0](https://github.com/dvsa/vol-app/compare/v6.3.2...v6.4.0) (2025-09-16)


### Features

* updated Internal heading to read VOL instead of OLCS - VOL-6593 ([#1129](https://github.com/dvsa/vol-app/issues/1129)) ([835df38](https://github.com/dvsa/vol-app/commit/835df3877a9963fd4d5f539fe442b4da3a72c59f))


### Bug Fixes

* match session.gc_maxlifetime to match what puppet was setting on ec2 instances ([#1133](https://github.com/dvsa/vol-app/issues/1133)) ([2bba0b3](https://github.com/dvsa/vol-app/commit/2bba0b386898192059934881b84a9f03140841a0))
* trigger CD job ([#1126](https://github.com/dvsa/vol-app/issues/1126)) ([90d474b](https://github.com/dvsa/vol-app/commit/90d474bccedbbdb28870c5dcdfdff636f1bdb5bd))
* trigger CD job ([#1130](https://github.com/dvsa/vol-app/issues/1130)) ([c780dc1](https://github.com/dvsa/vol-app/commit/c780dc1b32c94d17b92533a2dabd5bead2735ea8))

## [6.3.2](https://github.com/dvsa/vol-app/compare/v6.3.1...v6.3.2) (2025-09-09)


### Bug Fixes

* rerun cd after termination on previous release run ([#1124](https://github.com/dvsa/vol-app/issues/1124)) ([9095025](https://github.com/dvsa/vol-app/commit/9095025e650aa4e967e6a2f1e106ebc12a4f7410))

## [6.3.1](https://github.com/dvsa/vol-app/compare/v6.3.0...v6.3.1) (2025-09-09)


### Bug Fixes

* another conditional for lb rules ([#1122](https://github.com/dvsa/vol-app/issues/1122)) ([ff214ed](https://github.com/dvsa/vol-app/commit/ff214ed5a202ccf62aa52f093f242b79d042b1e5))
* remove pdf-convertor from prod  ([#1119](https://github.com/dvsa/vol-app/issues/1119)) ([95cb7f0](https://github.com/dvsa/vol-app/commit/95cb7f08a1814e1a01f2e1454f92336a5b93638e))
* resolve build pipeline scanning issues ([#1118](https://github.com/dvsa/vol-app/issues/1118)) ([a3ac52a](https://github.com/dvsa/vol-app/commit/a3ac52a31f627978efa09d0fb29b4ee81721246b))

## [6.3.0](https://github.com/dvsa/vol-app/compare/v6.2.0...v6.3.0) (2025-09-08)


### Features

* vol-6098 remove usage of laminas-json replace with native php ([#1069](https://github.com/dvsa/vol-app/issues/1069)) ([bdaef45](https://github.com/dvsa/vol-app/commit/bdaef45c2bd71f2f59910fe341da0d68e438f480))


### Bug Fixes

* remove proving renderer ([#1115](https://github.com/dvsa/vol-app/issues/1115)) ([929d73f](https://github.com/dvsa/vol-app/commit/929d73fb569fc0df566d1db8683e321e2fbb6570))

## [6.2.0](https://github.com/dvsa/vol-app/compare/v6.1.4...v6.2.0) (2025-09-05)


### Features

* non-windows, containerised pdf renderer solution proposal ([#970](https://github.com/dvsa/vol-app/issues/970)) ([cedac7a](https://github.com/dvsa/vol-app/commit/cedac7a93ddd25bc5fb5696819205e5083bc58b6))
* printpit docker container for print testing ([#1105](https://github.com/dvsa/vol-app/issues/1105)) ([0b90009](https://github.com/dvsa/vol-app/commit/0b90009bb859e4c3d8d8fcd9c1692b8fd0d9d1fe))


### Bug Fixes

* add cups-client to get lpr command in batch container ([#1099](https://github.com/dvsa/vol-app/issues/1099)) ([fd78b69](https://github.com/dvsa/vol-app/commit/fd78b69f936569ba419cf0bbe5ff3f9efe22f830))
* add listener toggle to prod and fix schedule issue ([#1104](https://github.com/dvsa/vol-app/issues/1104)) ([72350ae](https://github.com/dvsa/vol-app/commit/72350aee7f4520f081ec5d6e7163a70134f54c19))
* added env port rules ([#1112](https://github.com/dvsa/vol-app/issues/1112)) ([39549f4](https://github.com/dvsa/vol-app/commit/39549f48dd11fa890c97a3247725bbee367b5383))
* added port options ([#1110](https://github.com/dvsa/vol-app/issues/1110)) ([2055327](https://github.com/dvsa/vol-app/commit/2055327a4f31525135dffd5ec1dbb7c26b5a98d1))
* bake versions into container images built by the cd pipeline ([#1100](https://github.com/dvsa/vol-app/issues/1100)) ([9278030](https://github.com/dvsa/vol-app/commit/927803086496ef56ae12d2c83eaf6bd12f1105df))
* conditional syntax ([#1108](https://github.com/dvsa/vol-app/issues/1108)) ([cc580bd](https://github.com/dvsa/vol-app/commit/cc580bdd237a083fb8c862f7ba0557ecabe360ba))
* continuation checklists no longer print automatically VOL-6539 ([#1107](https://github.com/dvsa/vol-app/issues/1107)) ([79471ea](https://github.com/dvsa/vol-app/commit/79471ea7487a40f932941e35bbd8766559278ec7))
* remove container port options ([#1111](https://github.com/dvsa/vol-app/issues/1111)) ([c27eb94](https://github.com/dvsa/vol-app/commit/c27eb942ef0ed34dfc2a816e1163610b35e0b263))
* renderer container repo ([#1109](https://github.com/dvsa/vol-app/issues/1109)) ([9c7e0c8](https://github.com/dvsa/vol-app/commit/9c7e0c865a1010afc776789108f70e2457b9106c))
* tag prod tf apply with correct environment to add approval gate … ([#1103](https://github.com/dvsa/vol-app/issues/1103)) ([8c12aec](https://github.com/dvsa/vol-app/commit/8c12aec61c0a08e339cff248afec4368eee6a3a2))

## [6.1.4](https://github.com/dvsa/vol-app/compare/v6.1.3...v6.1.4) (2025-08-28)


### Bug Fixes

* add try and desired_count to ecs module ([#1096](https://github.com/dvsa/vol-app/issues/1096)) ([c88f07c](https://github.com/dvsa/vol-app/commit/c88f07c086d54268229c3f0a1c33ab35e0661473))

## [6.1.3](https://github.com/dvsa/vol-app/compare/v6.1.2...v6.1.3) (2025-08-27)


### Bug Fixes

* account for transxchange prod was also incorrect for sts policy ([#1091](https://github.com/dvsa/vol-app/issues/1091)) ([cbc6d40](https://github.com/dvsa/vol-app/commit/cbc6d4047cd942de21bafb8f1223f85623f1a59a))
* align prep and prod with proven dev/int general queue schedules ([#1094](https://github.com/dvsa/vol-app/issues/1094)) ([08be7e9](https://github.com/dvsa/vol-app/commit/08be7e93c3824c5e7a511b0ef07dd0e4c8006166))
* update PROD batch schedules for 24x7, replaced prod deploy backstop to only block release candidates ([#1092](https://github.com/dvsa/vol-app/issues/1092)) ([f2798a9](https://github.com/dvsa/vol-app/commit/f2798a9ed6a59dce372205f16c261c57613699d1))

## [6.1.2](https://github.com/dvsa/vol-app/compare/v6.1.1...v6.1.2) (2025-08-27)


### Bug Fixes

* add a default false for aweOptions-&gt;s3-&gt;use_path_style_endpoint config to stop warnings in nonprod and prod ([#1090](https://github.com/dvsa/vol-app/issues/1090)) ([b3d731a](https://github.com/dvsa/vol-app/commit/b3d731a4945adbc6c45d477c9f0f57b1ca832b6d))
* batch permissions arguments ([#1086](https://github.com/dvsa/vol-app/issues/1086)) ([6f30ffc](https://github.com/dvsa/vol-app/commit/6f30ffc27d3c0b740dd4c2f4b25d6d3a84cfc800))

## [6.1.1](https://github.com/dvsa/vol-app/compare/v6.1.0...v6.1.1) (2025-08-26)


### Bug Fixes

* upped rule priority ([#1084](https://github.com/dvsa/vol-app/issues/1084)) ([953842f](https://github.com/dvsa/vol-app/commit/953842f6e20cf7cdc8844c0c017da7e7ea99d58f))

## [6.1.0](https://github.com/dvsa/vol-app/compare/v6.0.2...v6.1.0) (2025-08-22)


### Features

* add duplicate removal aws batch job and schedule - previously m… ([#1066](https://github.com/dvsa/vol-app/issues/1066)) ([f05beab](https://github.com/dvsa/vol-app/commit/f05beab7587b425d8bfd0a3a6daffda7171e22cc))
* add proving target groups ([#1029](https://github.com/dvsa/vol-app/issues/1029)) ([d634f0d](https://github.com/dvsa/vol-app/commit/d634f0df53352bd441108cb6264e4820c1a75e1d))
* adding public iuweb routing for ecs ([#1060](https://github.com/dvsa/vol-app/issues/1060)) ([3c88517](https://github.com/dvsa/vol-app/commit/3c8851769225100f60be20daa269dce6c9227fa8))
* include prod in ci checks ([#1063](https://github.com/dvsa/vol-app/issues/1063)) ([ef4204d](https://github.com/dvsa/vol-app/commit/ef4204dc341b4392b5805835cf4fb9b4efdef14f))
* prod tf plan ([#1065](https://github.com/dvsa/vol-app/issues/1065)) ([02aa3b0](https://github.com/dvsa/vol-app/commit/02aa3b006f8a3202ab894001e4a1a9ac67514b7f))
* public lorry & bus search person search disclaimer and licence attachment status AND youtube help link for adding operating centre ([#1012](https://github.com/dvsa/vol-app/issues/1012)) ([3159c4a](https://github.com/dvsa/vol-app/commit/3159c4a2bda6544f47a177b5a4372a495c6341f4))
* remove search ([#1062](https://github.com/dvsa/vol-app/issues/1062)) ([307265f](https://github.com/dvsa/vol-app/commit/307265f4352b837044c6d2088d7cc09cddc42d6d))
* verbose output for commands that had it in prod JS ([#1072](https://github.com/dvsa/vol-app/issues/1072)) ([d06e7cf](https://github.com/dvsa/vol-app/commit/d06e7cf59096d2a7409f173bde93605958319f1b))


### Bug Fixes

* add a timeout to data-retention jobs to allow their long runtimes ([#1064](https://github.com/dvsa/vol-app/issues/1064)) ([0a83c61](https://github.com/dvsa/vol-app/commit/0a83c6138c6a9b72f1bb1f12969b40578395a73b))
* add missing lb rules ([#1078](https://github.com/dvsa/vol-app/issues/1078)) ([1224f0d](https://github.com/dvsa/vol-app/commit/1224f0dcce18c484ebb604f71db99750797914c7))
* bumping .gitignore ([#1081](https://github.com/dvsa/vol-app/issues/1081)) ([aa06700](https://github.com/dvsa/vol-app/commit/aa06700f2f330428984fdebce435196fa4269d93))
* bumping git ignore ([#1083](https://github.com/dvsa/vol-app/issues/1083)) ([1813b6f](https://github.com/dvsa/vol-app/commit/1813b6f453f99f95bf13db1064dfb9e583c6f349))
* correct allocate permits queue job include type ([#1061](https://github.com/dvsa/vol-app/issues/1061)) ([e5e6a88](https://github.com/dvsa/vol-app/commit/e5e6a88eb0f2df9f1ae5dc984de66a74435ee5ee))
* ecs hosts use specific config param for api hostname ([#1079](https://github.com/dvsa/vol-app/issues/1079)) ([63019bc](https://github.com/dvsa/vol-app/commit/63019bc6c85fd92928ea5f09b0ebe0d9e1775981))
* lb rule priority  ([#1052](https://github.com/dvsa/vol-app/issues/1052)) ([e6ed6c6](https://github.com/dvsa/vol-app/commit/e6ed6c617d7a14f2ab92a03a80bcd6ab05a98ef8))
* listener rule priorities ([#1051](https://github.com/dvsa/vol-app/issues/1051)) ([c5ef671](https://github.com/dvsa/vol-app/commit/c5ef671f89f2e7b002078e888539e9c0ca902dda))
* modify listener rules to add preview to ecs ([#1055](https://github.com/dvsa/vol-app/issues/1055)) ([80f734b](https://github.com/dvsa/vol-app/commit/80f734b1d226ebc14d7198b7c9c5b2d4d762d97d))
* prod apply param refs ([#1067](https://github.com/dvsa/vol-app/issues/1067)) ([8056760](https://github.com/dvsa/vol-app/commit/8056760da532a47ab2dbc6d392d998a8ff155f6b))
* remove remaining code around stored cards VOL-6371 ([#1037](https://github.com/dvsa/vol-app/issues/1037)) ([802463b](https://github.com/dvsa/vol-app/commit/802463b33a9958f3bf80324f0318a91b41ad92d9))
* resolve name mismatch for transxchange consumer role ([#1082](https://github.com/dvsa/vol-app/issues/1082)) ([dc8d2f3](https://github.com/dvsa/vol-app/commit/dc8d2f33c14584e0d683eb94d4c5bae96dd04ef7))
* restore artefact download step removed when search container build stuff removed ([#1080](https://github.com/dvsa/vol-app/issues/1080)) ([76b39ba](https://github.com/dvsa/vol-app/commit/76b39bad1aa1d80df25f178ff414abe2d47d9e4a))
* update provider to resolve bug ([#1015](https://github.com/dvsa/vol-app/issues/1015)) ([16cc03a](https://github.com/dvsa/vol-app/commit/16cc03a9aee38913cb69a98e8b4f77e2fd36cb40))
* update rule priority ([#1068](https://github.com/dvsa/vol-app/issues/1068)) ([a452a49](https://github.com/dvsa/vol-app/commit/a452a4926493209a2095a18600c78c426243190a))

## [6.0.2](https://github.com/dvsa/vol-app/compare/v6.0.1...v6.0.2) (2025-07-31)


### Bug Fixes

* add underline tool to editor js configuration ([#1009](https://github.com/dvsa/vol-app/issues/1009)) ([27b3a6c](https://github.com/dvsa/vol-app/commit/27b3a6c8c3a57dfbbe449a0c15fb999331b12568))
* psv variations no longer show steps required for only restricted licences VOL-6504 ([#1008](https://github.com/dvsa/vol-app/issues/1008)) ([24e92a4](https://github.com/dvsa/vol-app/commit/24e92a4900c8e42448a4b12586b434bc3fc39006))

## [6.0.1](https://github.com/dvsa/vol-app/compare/v6.0.0...v6.0.1) (2025-07-28)


### Bug Fixes

* remove reference to the old update command for vehicles declarations ([#1006](https://github.com/dvsa/vol-app/issues/1006)) ([8c49a6a](https://github.com/dvsa/vol-app/commit/8c49a6a21cca465c2330d78e3c0332d1c721cc19))

## [6.0.0](https://github.com/dvsa/vol-app/compare/v5.19.0...v6.0.0) (2025-07-24)


### ⚠ BREAKING CHANGES

* enhance PSV restricted app journey VOL-5882 ([#1005](https://github.com/dvsa/vol-app/issues/1005))

### Features

* add application tracking fields in prep for new internal psv journey VOL-6466 VOL-5882 ([#987](https://github.com/dvsa/vol-app/issues/987)) ([aa26e1b](https://github.com/dvsa/vol-app/commit/aa26e1b52e26f856b771038e7af14368c0195a6d))
* add link to mprs ([#995](https://github.com/dvsa/vol-app/issues/995)) ([e5ac002](https://github.com/dvsa/vol-app/commit/e5ac0022a1b7fe7cf61917d9844ac6229255de90))
* added prod env tf ([#737](https://github.com/dvsa/vol-app/issues/737)) ([e0ba9ee](https://github.com/dvsa/vol-app/commit/e0ba9ee28d68ee696267afc2614e220d5d67cc06))
* correspondence inbox messages are no longer printed VOL-6467 ([#992](https://github.com/dvsa/vol-app/issues/992)) ([c43d994](https://github.com/dvsa/vol-app/commit/c43d994fcb65b77f4d5546a799a27daae4313b34))
* editorjs implementation for case submission comments ([56d70a9](https://github.com/dvsa/vol-app/commit/56d70a9b5793730f944dacd6ae3761372d813983))
* enhance PSV restricted app journey VOL-5882 ([#1005](https://github.com/dvsa/vol-app/issues/1005)) ([8779c27](https://github.com/dvsa/vol-app/commit/8779c27098aa7b9f63d928c09f866d654096ff1d))
* replace tinyMCE with editorJS ([56d70a9](https://github.com/dvsa/vol-app/commit/56d70a9b5793730f944dacd6ae3761372d813983))
* replace tinyMCE with EditorJS and implement conversion service from editorJS JSON to HTML ([56d70a9](https://github.com/dvsa/vol-app/commit/56d70a9b5793730f944dacd6ae3761372d813983))
* update DTOs and unit tests for refactored tinymce to editorJS work ([56d70a9](https://github.com/dvsa/vol-app/commit/56d70a9b5793730f944dacd6ae3761372d813983))
* use editorjs instead of tinymce for case submission comments ([#949](https://github.com/dvsa/vol-app/issues/949)) ([56d70a9](https://github.com/dvsa/vol-app/commit/56d70a9b5793730f944dacd6ae3761372d813983))


### Bug Fixes

* amend timings process queue ([#978](https://github.com/dvsa/vol-app/issues/978)) ([2ee38ae](https://github.com/dvsa/vol-app/commit/2ee38aeceb6db8d0fe2a6b2863430ca12d057650))
* limit provider ([#953](https://github.com/dvsa/vol-app/issues/953)) ([d7c0374](https://github.com/dvsa/vol-app/commit/d7c0374a5b3054555c37f4e283d5346f69c85287))
* resolve timing issues with process queue ([#975](https://github.com/dvsa/vol-app/issues/975)) ([f1aafbb](https://github.com/dvsa/vol-app/commit/f1aafbb1fd928c2800dbc5021518056cfbc3c07d))
* static asset cache buster broken on production when using release strategy ([#968](https://github.com/dvsa/vol-app/issues/968)) ([0d8b7f1](https://github.com/dvsa/vol-app/commit/0d8b7f17588a9d82edbbaeef45ffdbceb234ea3b))
* trigger-cd-20-july-1153 ([#951](https://github.com/dvsa/vol-app/issues/951)) ([242f22f](https://github.com/dvsa/vol-app/commit/242f22ff78d346799f2007f6e873f73b36ae2038))
* update tf providers for envs ([#954](https://github.com/dvsa/vol-app/issues/954)) ([22ddaa4](https://github.com/dvsa/vol-app/commit/22ddaa4f161dd1ba2c756052b1cc62aa0e06cbc2))

## [5.19.0](https://github.com/dvsa/vol-app/compare/v5.18.1...v5.19.0) (2025-06-19)


### Features

* implement GovUK Refresh to SS & cache busting on SS and IU ([#888](https://github.com/dvsa/vol-app/issues/888)) ([21a8253](https://github.com/dvsa/vol-app/commit/21a8253408635a11a30b1996c684b51e2f1358c3))
* interim workflow dispatch option for assets builds to allow testing assets from branch with build wrapper ([#906](https://github.com/dvsa/vol-app/issues/906)) ([31e4c27](https://github.com/dvsa/vol-app/commit/31e4c276be285ec6cb462851653bba68b05715ec))
* toggle to disable scaling policies for ecs services ([#907](https://github.com/dvsa/vol-app/issues/907)) ([353c75f](https://github.com/dvsa/vol-app/commit/353c75fbeec39c30041d8fe24742bee322da2954))
* use lineName instead of ServiceCode to populate VOL serviceNo ([#916](https://github.com/dvsa/vol-app/issues/916)) ([717944e](https://github.com/dvsa/vol-app/commit/717944e3944f1ab11c8bd26244f2b438ae7285f5))


### Bug Fixes

* add missing navigation id on service navigation, to fix javascript error VOL-6389 ([#915](https://github.com/dvsa/vol-app/issues/915)) ([6b1a891](https://github.com/dvsa/vol-app/commit/6b1a8913a5807fdc48d15ea88f920f785360beff))
* add push option to assets workflow dispatch ([#909](https://github.com/dvsa/vol-app/issues/909)) ([25273be](https://github.com/dvsa/vol-app/commit/25273be0f1016fbcd3bb7c7b8ff8c1fbe3db4d48))
* allow sameorigin frame embeds to fix Split Screen functionality ([#905](https://github.com/dvsa/vol-app/issues/905)) ([a450c4c](https://github.com/dvsa/vol-app/commit/a450c4cf3a8ba814fceb55b9bbc1f1bca2e9abf1))
* change process queue timing ([#934](https://github.com/dvsa/vol-app/issues/934)) ([72ca2d4](https://github.com/dvsa/vol-app/commit/72ca2d45dadf0bb613a9e8bc3ec55965c03fac23))
* cleaned up phpcs errors for green ci ([#927](https://github.com/dvsa/vol-app/issues/927)) ([e5e2bba](https://github.com/dvsa/vol-app/commit/e5e2bbae2822e96819752dd486b47f13d677e7d8))
* correct syntax for daily timestamp ([#911](https://github.com/dvsa/vol-app/issues/911)) ([bf35daf](https://github.com/dvsa/vol-app/commit/bf35dafd00e97143ae3b55f5c6f1f6159a64b0fe))
* disable listener rule prep ([#950](https://github.com/dvsa/vol-app/issues/950)) ([a2dce9d](https://github.com/dvsa/vol-app/commit/a2dce9d91637475df5ebfcb4d89224895f8fa7b6))
* disable target group if no listener rule enabled ([#892](https://github.com/dvsa/vol-app/issues/892)) ([ceb7e0b](https://github.com/dvsa/vol-app/commit/ceb7e0bef04f6e46cdacf04cba08c1f299f1f498))
* reindex script fixes ([#921](https://github.com/dvsa/vol-app/issues/921)) ([7e12c46](https://github.com/dvsa/vol-app/commit/7e12c46e10632421662d930bf772f9e0196e1568))
* remove plugin from template ([#904](https://github.com/dvsa/vol-app/issues/904)) ([89e4fad](https://github.com/dvsa/vol-app/commit/89e4faddeef0a2cb8124fa408720079865692704))
* resolve styling issues on some snapshots ([#901](https://github.com/dvsa/vol-app/issues/901)) ([9a56b8c](https://github.com/dvsa/vol-app/commit/9a56b8cc1312cec08b6dc3201f60cfe3329592cb))
* search config syntax ([#918](https://github.com/dvsa/vol-app/issues/918)) ([02652b5](https://github.com/dvsa/vol-app/commit/02652b5e30ca48f77581ff44932a946081e5ae20))
* set timestamps to always be today ([#914](https://github.com/dvsa/vol-app/issues/914)) ([8f8b440](https://github.com/dvsa/vol-app/commit/8f8b44092e3e8e60b3ed3e046802e3ed0f3da637))
* specify necessary permission for standalone dispatch ([#910](https://github.com/dvsa/vol-app/issues/910)) ([91849dd](https://github.com/dvsa/vol-app/commit/91849dd7d6fb573a930fe866dce9757507458f5c))
* specify nginx client max body to match php upload limit ([#902](https://github.com/dvsa/vol-app/issues/902)) ([71c0475](https://github.com/dvsa/vol-app/commit/71c0475fc35e6346a44e87fe60e9f80e969d8c31))
* standardise Node.js requirements and resolve compatibility for local refresh ([#925](https://github.com/dvsa/vol-app/issues/925)) ([b93df0c](https://github.com/dvsa/vol-app/commit/b93df0cbd7b12284ff911aa31404a51a7f54a59b))
* switch lb rule for prep ([#913](https://github.com/dvsa/vol-app/issues/913)) ([cf3085b](https://github.com/dvsa/vol-app/commit/cf3085b31a632d45901f3da4fa2341ca48ad2630))
* switching to reindex script ([#920](https://github.com/dvsa/vol-app/issues/920)) ([2f2350d](https://github.com/dvsa/vol-app/commit/2f2350dcb3f715966adb70d4f7bdb7aa6fb82ec4))
* testing multiple input over cron ([#917](https://github.com/dvsa/vol-app/issues/917)) ([733d76c](https://github.com/dvsa/vol-app/commit/733d76c6c7611b0595834e986ed68478db0bfe08))
* tweaks for stan psalm vol app ci ([#924](https://github.com/dvsa/vol-app/issues/924)) ([12a327d](https://github.com/dvsa/vol-app/commit/12a327dcc7db4e3eaf942b28b26cbc0ff3e06f76))

## [5.18.1](https://github.com/dvsa/vol-app/compare/v5.18.0...v5.18.1) (2025-05-28)


### Features

* deploy int search ([#890](https://github.com/dvsa/vol-app/issues/890)) ([8ab0238](https://github.com/dvsa/vol-app/commit/8ab0238fc850c4402465c6a5ed7a877ca40c69f7))
* using cron to rotate daily index ([#897](https://github.com/dvsa/vol-app/issues/897)) ([85bfcbd](https://github.com/dvsa/vol-app/commit/85bfcbd104631383eb774ab65ba5f10611eff53b))


### Miscellaneous Chores

* release 5.18.1 ([#899](https://github.com/dvsa/vol-app/issues/899)) ([5d443ba](https://github.com/dvsa/vol-app/commit/5d443bac30a99ee059eb2c67274c3501617da418))

## [5.18.0](https://github.com/dvsa/vol-app/compare/v5.17.0...v5.18.0) (2025-05-19)


### Features

* choice to develop using local copies of vol vendor repos VOL-6308 ([#856](https://github.com/dvsa/vol-app/issues/856)) ([74072ec](https://github.com/dvsa/vol-app/commit/74072ec7e9441ce21d04c46deeea26f1ce887796))
* new route for main occupation criteria guidance page plus dependency bump ([#850](https://github.com/dvsa/vol-app/issues/850)) ([2c57977](https://github.com/dvsa/vol-app/commit/2c579770649ef9a0b5603ca447b8718d315f3499))
* schema additions for new PSV restricted journey VOL-5882 ([#847](https://github.com/dvsa/vol-app/issues/847)) ([aaaadbd](https://github.com/dvsa/vol-app/commit/aaaadbd8ab484ec33c41a8947c30a6ed146d1d44))
* search lb conditional ([#849](https://github.com/dvsa/vol-app/issues/849)) ([03a3788](https://github.com/dvsa/vol-app/commit/03a378803721efb67d65328b99c1fb96545105e7))
* updated forms and removed stored cards logic ([#853](https://github.com/dvsa/vol-app/issues/853)) ([d15d632](https://github.com/dvsa/vol-app/commit/d15d6322505a926a9a75212d7266146d3d8af9b9))
* updated olcs-common for Ts&Cs change and remove defective query ([#878](https://github.com/dvsa/vol-app/issues/878)) ([579dd50](https://github.com/dvsa/vol-app/commit/579dd50d6d8b576fe221f11d5e7de067437a1497))


### Bug Fixes

* address search alias issues ([#877](https://github.com/dvsa/vol-app/issues/877)) ([e291e9b](https://github.com/dvsa/vol-app/commit/e291e9b3f9e453b74bf7d5717eea92f8a4234a4e))
* create lastrun folder ([#864](https://github.com/dvsa/vol-app/issues/864)) ([e8b34f8](https://github.com/dvsa/vol-app/commit/e8b34f85c16e21d2d45873b7ae4a0400b41f133c))
* further bumping memory ([#866](https://github.com/dvsa/vol-app/issues/866)) ([e0ec2b6](https://github.com/dvsa/vol-app/commit/e0ec2b608b1df504ed9cd0805e7807fa10fc4941))
* possible rollover alias fix for search indicies ([#871](https://github.com/dvsa/vol-app/issues/871)) ([70088f2](https://github.com/dvsa/vol-app/commit/70088f23b905d8a94863e867152cd147196c6946))
* re-add search ([#843](https://github.com/dvsa/vol-app/issues/843)) ([3ae5b2d](https://github.com/dvsa/vol-app/commit/3ae5b2d54e813fb663c400b3b490239da2679919))
* remove duplicates ([#879](https://github.com/dvsa/vol-app/issues/879)) ([472a0a0](https://github.com/dvsa/vol-app/commit/472a0a0da245296ff2cb6fcddf9ec550af6a22c9))
* remove unused write index ([#870](https://github.com/dvsa/vol-app/issues/870)) ([391d8b0](https://github.com/dvsa/vol-app/commit/391d8b0329e4ace26fc4aaee1b431da32c4e37c9))
* template policy issues ([#854](https://github.com/dvsa/vol-app/issues/854)) ([d68f999](https://github.com/dvsa/vol-app/commit/d68f999c67d9b797bc3c95dbd11760f284738554))
* testing rollover index policy ([#867](https://github.com/dvsa/vol-app/issues/867)) ([0bf0dda](https://github.com/dvsa/vol-app/commit/0bf0dda196339debee3cf3b95bc7027ce5ebdd49))
* updated index templates  ([#868](https://github.com/dvsa/vol-app/issues/868)) ([37632e5](https://github.com/dvsa/vol-app/commit/37632e517dcb6756b4e30fb1805db2d7c4a876ce))
* updated java memory limit ([#865](https://github.com/dvsa/vol-app/issues/865)) ([ee4d9f9](https://github.com/dvsa/vol-app/commit/ee4d9f9c0acda65c22377750c1a79d024e345bda))
* updated search resources ([#863](https://github.com/dvsa/vol-app/issues/863)) ([b8b70cd](https://github.com/dvsa/vol-app/commit/b8b70cd5b36dc4cba79de8cdde3049286ccca8e4))
* use search security group ([#862](https://github.com/dvsa/vol-app/issues/862)) ([6b50bc1](https://github.com/dvsa/vol-app/commit/6b50bc10db9002fd8f542fc22d9dfe56c8538be2))

## [5.17.0](https://github.com/dvsa/vol-app/compare/v5.16.0...v5.17.0) (2025-04-23)


### Features

* 5950 containers search - testing search service ([#713](https://github.com/dvsa/vol-app/issues/713)) ([d7f5a94](https://github.com/dvsa/vol-app/commit/d7f5a947363e9a79a16323bb3bf418cc3a15bfbe))
* add search image tagging ([#733](https://github.com/dvsa/vol-app/issues/733)) ([da332e8](https://github.com/dvsa/vol-app/commit/da332e8326a08fa3ec809819c39547114b145e49))
* push the container images proven by dev/int vfts to prod ECR repo ([#708](https://github.com/dvsa/vol-app/issues/708)) ([75e744e](https://github.com/dvsa/vol-app/commit/75e744e2be910fb822bd46218b4a0603b957713b))
* updated gitignore ([#716](https://github.com/dvsa/vol-app/issues/716)) ([1a23040](https://github.com/dvsa/vol-app/commit/1a23040d73807d6a0f5251a8450e0a248fddba0f))
* updated GOV.UK header and nav to meet GDS standards ([#801](https://github.com/dvsa/vol-app/issues/801)) ([6e39b20](https://github.com/dvsa/vol-app/commit/6e39b2090a14b22f0a1e23cb89b04a7bf7f1e3d2))
* updated govuk-frontend to version 5.9.0 fix deprecations ([#826](https://github.com/dvsa/vol-app/issues/826)) ([176c0c1](https://github.com/dvsa/vol-app/commit/176c0c170189d2ea22f8027e7679b6d4325a3545))
* updated the cookie banner’s behaviour and appearance to meet GDS ([#784](https://github.com/dvsa/vol-app/issues/784)) ([78e7248](https://github.com/dvsa/vol-app/commit/78e7248570dc75e8313f1efb196769843b080af0))


### Bug Fixes

* add prep github env to oidc subjects ([#764](https://github.com/dvsa/vol-app/issues/764)) ([fc7491d](https://github.com/dvsa/vol-app/commit/fc7491d04c575193701b2a80a0d0bef2fa8c457c))
* add prep job alert email ([#709](https://github.com/dvsa/vol-app/issues/709)) ([24d4bbb](https://github.com/dvsa/vol-app/commit/24d4bbb7e7f9f714de6b13022ceb7c1aa7d11484))
* add required permissions block for OIDC assumption ([#721](https://github.com/dvsa/vol-app/issues/721)) ([6982574](https://github.com/dvsa/vol-app/commit/698257468e62091f0182bfeab95531353712527b))
* add tf vars and outputs for prep rollback step to consume when needed ([#758](https://github.com/dvsa/vol-app/issues/758)) ([f523f0e](https://github.com/dvsa/vol-app/commit/f523f0eafa37c4df06d23b92ad764c88c02982d3))
* added logstash debug mode ([#739](https://github.com/dvsa/vol-app/issues/739)) ([576aa18](https://github.com/dvsa/vol-app/commit/576aa18cbd30a713d32649e7c2e3ef781f5a6702))
* alb target for prep ([#790](https://github.com/dvsa/vol-app/issues/790)) ([61d0cab](https://github.com/dvsa/vol-app/commit/61d0cab842be56f672c1f8499548fc864a5087a0))
* also unlink applicaiton on user deleting upload while still on form ([#756](https://github.com/dvsa/vol-app/issues/756)) ([af7178e](https://github.com/dvsa/vol-app/commit/af7178ec2a7fd1bf75c76cc514a733ae06bf7522))
* amend target group logic to register with load balancer ([#810](https://github.com/dvsa/vol-app/issues/810)) ([fffe9f0](https://github.com/dvsa/vol-app/commit/fffe9f02f3613521ae3c129acc8a247dae44c2d7))
* another search fix ([#746](https://github.com/dvsa/vol-app/issues/746)) ([dbd7ad5](https://github.com/dvsa/vol-app/commit/dbd7ad59dd3e861b5e1238b1dd338df8468c44da))
* cd workflow ([#728](https://github.com/dvsa/vol-app/issues/728)) ([c38d12c](https://github.com/dvsa/vol-app/commit/c38d12c0d98c843c0bfd3342c400d1ee67461a6f))
* config path ([#770](https://github.com/dvsa/vol-app/issues/770)) ([248cfe5](https://github.com/dvsa/vol-app/commit/248cfe5d1e21dc3cc965709d9a7619ed747f3f35))
* delete prod ecr :latest tags before pushing as repos are immutable ([#750](https://github.com/dvsa/vol-app/issues/750)) ([edded37](https://github.com/dvsa/vol-app/commit/edded37b8044d340fa6b7504e2b3afe22a22c373))
* deleted document change history visibility issue vol-5967 ([#745](https://github.com/dvsa/vol-app/issues/745)) ([aaaeb72](https://github.com/dvsa/vol-app/commit/aaaeb72169a5752a730f42e1a0e21376fd098176))
* iam auth ([#769](https://github.com/dvsa/vol-app/issues/769)) ([83439b2](https://github.com/dvsa/vol-app/commit/83439b20c45d942162f73e7d968a8712e7f1d512))
* increase lifecycle policy to prevent images being overwritten so quickly ([#711](https://github.com/dvsa/vol-app/issues/711)) ([e04dd82](https://github.com/dvsa/vol-app/commit/e04dd82ab28e8c4f3fb86bc1a2d6699f7f6cd4f9))
* modify opensearch output config ([#767](https://github.com/dvsa/vol-app/issues/767)) ([a3010a2](https://github.com/dvsa/vol-app/commit/a3010a22e798b4ba43bd085d9dcde00e3f429423))
* more testing search permissions ([#731](https://github.com/dvsa/vol-app/issues/731)) ([618632e](https://github.com/dvsa/vol-app/commit/618632eca3fc58eb4683b406a56f660a96496db7))
* open search plugin ([#753](https://github.com/dvsa/vol-app/issues/753)) ([cfbd436](https://github.com/dvsa/vol-app/commit/cfbd4364ed1af2917ec27456c8f94f4d6598a88f))
* pre refs ([#761](https://github.com/dvsa/vol-app/issues/761)) ([7f7dec9](https://github.com/dvsa/vol-app/commit/7f7dec960e12a99e50e9c56e6ab0034bee19dd9b))
* provide single SMTP mailer config for production envirohments running on ECS - leave old ec2 config as it was ([#803](https://github.com/dvsa/vol-app/issues/803)) ([8817af4](https://github.com/dvsa/vol-app/commit/8817af42c4adc54dec3a31fda382298a3554687f))
* remove search as currently this is failing ([#814](https://github.com/dvsa/vol-app/issues/814)) ([1d40192](https://github.com/dvsa/vol-app/commit/1d401922232eab45b5cd375b916155777a51c188))
* removed incorrect debug ([#774](https://github.com/dvsa/vol-app/issues/774)) ([11eb364](https://github.com/dvsa/vol-app/commit/11eb3649f7ecd44312d51e9b9d86bbc771c4b442))
* resolve dependency issues without causing tuple errors ([#818](https://github.com/dvsa/vol-app/issues/818)) ([d99916c](https://github.com/dvsa/vol-app/commit/d99916c99a19b136a658646fa30f3bc849823a5f))
* run push to prod on ecr on arm64 runner so it grabs/pushes the right containers ([#738](https://github.com/dvsa/vol-app/issues/738)) ([d706787](https://github.com/dvsa/vol-app/commit/d7067878b60b608c9b285ce64cb2915fb14850d6))
* search busreg template and duplicates ([#776](https://github.com/dvsa/vol-app/issues/776)) ([43c7dd4](https://github.com/dvsa/vol-app/commit/43c7dd42a78265d8f97a0fea517ef6ee0dcfd9f0))
* search perms ([#730](https://github.com/dvsa/vol-app/issues/730)) ([b27af9e](https://github.com/dvsa/vol-app/commit/b27af9e3b6f7087ee5a1de37fc9b91ebc98355cf))
* set ecs compatibility ([#773](https://github.com/dvsa/vol-app/issues/773)) ([9a68c4c](https://github.com/dvsa/vol-app/commit/9a68c4c10fc0b014764afa277ed459e387ed0c20))
* testing opensearch automated rollover ([#802](https://github.com/dvsa/vol-app/issues/802)) ([43ec000](https://github.com/dvsa/vol-app/commit/43ec0000d5a3b0487a49a21541864159907eb1e2))
* testing search index policy ([#805](https://github.com/dvsa/vol-app/issues/805)) ([08f5afe](https://github.com/dvsa/vol-app/commit/08f5afe24eeffac3bf165c057a982528eb77d53c))
* toggling listener_rule to true ([#821](https://github.com/dvsa/vol-app/issues/821)) ([5867a4b](https://github.com/dvsa/vol-app/commit/5867a4b3ba69b8731fae197b8ef9419bd1855d7d))
* tweak to supress linting error in CD pipeline ([#726](https://github.com/dvsa/vol-app/issues/726)) ([8cbd79e](https://github.com/dvsa/vol-app/commit/8cbd79e1da465865fd7e3de2d4c7027f7c055a1f))
* update dockerfile ([#729](https://github.com/dvsa/vol-app/issues/729)) ([fd5a968](https://github.com/dvsa/vol-app/commit/fd5a9687f9a535c8d863dce9410e96fcb258ce60))
* update jdbc library path ([#775](https://github.com/dvsa/vol-app/issues/775)) ([4ff8c51](https://github.com/dvsa/vol-app/commit/4ff8c5129950c179b32c376b3312c630143727a3))
* update prep jobs ([#757](https://github.com/dvsa/vol-app/issues/757)) ([ebf4762](https://github.com/dvsa/vol-app/commit/ebf476288921c5ac8976ff3f2a8f27189bef8289))
* updated gitignore ([#727](https://github.com/dvsa/vol-app/issues/727)) ([10ba70e](https://github.com/dvsa/vol-app/commit/10ba70ea360b69491cafe6bd625946fd11e173b6))
* updated the wording on cookies banner to meet GDS standards ([#804](https://github.com/dvsa/vol-app/issues/804)) ([244c8dd](https://github.com/dvsa/vol-app/commit/244c8ddaad71d3cd7b4e21c80aee05a3a8693f17))

## [5.16.0](https://github.com/dvsa/vol-app/compare/v5.14.1...v5.16.0) (2025-03-13)


### Features

* 5908 added ecs dashboard ([#633](https://github.com/dvsa/vol-app/issues/633)) ([c1f1d05](https://github.com/dvsa/vol-app/commit/c1f1d05ebd3a78ec75b0f456535a485cfb8f5850))
* 5912 batch dashboard - failed job count graph ([#624](https://github.com/dvsa/vol-app/issues/624)) ([82f20bd](https://github.com/dvsa/vol-app/commit/82f20bd0faf670a6f207ead0bf80b189044eb83b))
* add application complete date for bus reg records VOL-6054 ([#687](https://github.com/dvsa/vol-app/issues/687)) ([93e6711](https://github.com/dvsa/vol-app/commit/93e6711d34ed3b62699c17b4bbe59bdd70d03cf3))
* add dbam jobs batch ([#671](https://github.com/dvsa/vol-app/issues/671)) ([0e7acb7](https://github.com/dvsa/vol-app/commit/0e7acb73818fceafe5e63d02ac99741cccca4b4f))
* add prerelase helper scripts ([#665](https://github.com/dvsa/vol-app/issues/665)) ([4022748](https://github.com/dvsa/vol-app/commit/402274836ca0cd72b41dffbca56e3aa4f02ab2f8))
* added erru request to applied penalties ([#674](https://github.com/dvsa/vol-app/issues/674)) ([f4e2a42](https://github.com/dvsa/vol-app/commit/f4e2a42678cf29b7fb335cfdede365e62e3cd115))
* allow prerelease branch action runs to assume oidc role ([#672](https://github.com/dvsa/vol-app/issues/672)) ([8c06341](https://github.com/dvsa/vol-app/commit/8c0634189525c4be1cda2d9ce095c1b96a566895))
* change INR factory and send msi response code, to allow reuse and fix connectivity VOL-5801 ([#678](https://github.com/dvsa/vol-app/issues/678)) ([15a632e](https://github.com/dvsa/vol-app/commit/15a632eb760918cd091cea5175929c3cd2c3b8c3))
* compatibility with twig version 3 ([#635](https://github.com/dvsa/vol-app/issues/635)) ([9e1eaa4](https://github.com/dvsa/vol-app/commit/9e1eaa40e46af01e4b94f7f53fd1baa6af19cb8c))
* filter messaging subjects by active categories VOL-6069 ([#693](https://github.com/dvsa/vol-app/issues/693)) ([f33c2ed](https://github.com/dvsa/vol-app/commit/f33c2ed9ac97e76969409ce75a00c1b972f4a0a1))
* internal users can't delete/modify last operator admin VOL-5918 VOL-4718 ([#628](https://github.com/dvsa/vol-app/issues/628)) ([4b7d88f](https://github.com/dvsa/vol-app/commit/4b7d88faf575071f937c0e0d6f34bddd18512358))
* messaging file uploads now enabled by default VOL-5988 ([#684](https://github.com/dvsa/vol-app/issues/684)) ([4143a02](https://github.com/dvsa/vol-app/commit/4143a02652156397a1a1f10776d5630fada156ed))
* msi responses are now sent immediately VOL-6022 ([#669](https://github.com/dvsa/vol-app/issues/669)) ([2dd552f](https://github.com/dvsa/vol-app/commit/2dd552fbe98d26fad971b34ce0de309f4309f2e6))
* use native arm runners for docker builds for performance and avoid segfault error ([#618](https://github.com/dvsa/vol-app/issues/618)) ([ee4eb6a](https://github.com/dvsa/vol-app/commit/ee4eb6a3e1f10b4d33bfbabea4f6278d7201100c))
* vol-5909 batch alert email ([#640](https://github.com/dvsa/vol-app/issues/640)) ([62ee53e](https://github.com/dvsa/vol-app/commit/62ee53e2a6b809e37b3c999aecd7dc76216426a5))


### Bug Fixes

* 5908 fix metrics ([#642](https://github.com/dvsa/vol-app/issues/642)) ([bd4d06d](https://github.com/dvsa/vol-app/commit/bd4d06ddcfadfe6a4096bb17d0c9bc900d146820))
* 5908 service dashboard final ([#646](https://github.com/dvsa/vol-app/issues/646)) ([27bf866](https://github.com/dvsa/vol-app/commit/27bf8667d1b98114490d4b7408493eb76b7d4c17))
* 5908 service dashboard metric object ([#644](https://github.com/dvsa/vol-app/issues/644)) ([0ea981b](https://github.com/dvsa/vol-app/commit/0ea981b1a5be324b4a8a4c0e19c9dd101d773efe))
* 5908 service dashboard metrics again ([#645](https://github.com/dvsa/vol-app/issues/645)) ([418a8d4](https://github.com/dvsa/vol-app/commit/418a8d488cc26f6d6a040bf033921877fe0b92e7))
* 5912 batch dashboard target name ([#622](https://github.com/dvsa/vol-app/issues/622)) ([1b2dc11](https://github.com/dvsa/vol-app/commit/1b2dc11740700ded6501b8d736fb4e327aa73708))
* add schedule to int queue jobs ([#637](https://github.com/dvsa/vol-app/issues/637)) ([c425a15](https://github.com/dvsa/vol-app/commit/c425a15ba5a0d3bee56f1ef93c8c884c9b4abfdb))
* add schedule to int queue jobs ([#643](https://github.com/dvsa/vol-app/issues/643)) ([187c5a9](https://github.com/dvsa/vol-app/commit/187c5a92a9920c6114776fed6a01ece911e78190))
* application complete date no longer copied to bus variations VOL-6054 ([#692](https://github.com/dvsa/vol-app/issues/692)) ([362ada1](https://github.com/dvsa/vol-app/commit/362ada1653be51a7ffd66092973614eea84ea826))
* batch failures log group policy ([#641](https://github.com/dvsa/vol-app/issues/641)) ([a59da34](https://github.com/dvsa/vol-app/commit/a59da34bee508fe7ad3185334f81963353b1c4d0))
* batch schedule per env names ([#638](https://github.com/dvsa/vol-app/issues/638)) ([4b3e6e2](https://github.com/dvsa/vol-app/commit/4b3e6e24e577127850af41bdcce6e55d9c9fa1d1))
* check for user before filtering read history ([#668](https://github.com/dvsa/vol-app/issues/668)) ([c5b0e05](https://github.com/dvsa/vol-app/commit/c5b0e0566bc8a73dd2c07c6f49d6025566a56aad))
* erru case tasks have action date the same as case creation date VOL-5817 ([#667](https://github.com/dvsa/vol-app/issues/667)) ([7bcf330](https://github.com/dvsa/vol-app/commit/7bcf330150375bd7ceed1ac9da0d72c94b4ed560))
* hardcoded account value ([#694](https://github.com/dvsa/vol-app/issues/694)) ([84f139f](https://github.com/dvsa/vol-app/commit/84f139f9fa756c7290cee338d48bee6bd3ae5568))
* partially agree removed when editing submission decisions VOL-6103 ([#691](https://github.com/dvsa/vol-app/issues/691)) ([f843244](https://github.com/dvsa/vol-app/commit/f843244d5bf539a4da0476af558a3c10b92bde7d))
* re add schedules ([#649](https://github.com/dvsa/vol-app/issues/649)) ([ab17c87](https://github.com/dvsa/vol-app/commit/ab17c87d2a33031a49fa67d3c51b28994867e13d))
* remove deleting of previous image - fix ([#670](https://github.com/dvsa/vol-app/issues/670)) ([eaf2ea3](https://github.com/dvsa/vol-app/commit/eaf2ea34d4a745683cf60351e100b4d92dd7d01c))
* remove documentation ([#656](https://github.com/dvsa/vol-app/issues/656)) ([0985eb2](https://github.com/dvsa/vol-app/commit/0985eb2fac4cbc32b39ca655c0da6656eb98db05))
* transfer VRM filter now loaded correctly from filter manager VOL-5975 ([#647](https://github.com/dvsa/vol-app/issues/647)) ([35a6b92](https://github.com/dvsa/vol-app/commit/35a6b92b11e5281b7b96a51874981c86a54f98f2))
* try creating EBSR sub-tmp folder if not exists ([#650](https://github.com/dvsa/vol-app/issues/650)) ([bcaacdb](https://github.com/dvsa/vol-app/commit/bcaacdbd132b9debcf7104d9e316a911929e47b0))
* unplanned deleting of previous images ([#657](https://github.com/dvsa/vol-app/issues/657)) ([33f2542](https://github.com/dvsa/vol-app/commit/33f25424929b5588286580787e282e001d8afab4))


### Miscellaneous Chores

* bump to 5.16.0 to match olcs-etl ([#707](https://github.com/dvsa/vol-app/issues/707)) ([3ff0900](https://github.com/dvsa/vol-app/commit/3ff0900769d27f11a82c422fa2630c4da8e8ce81))

## [5.14.1](https://github.com/dvsa/vol-app/compare/v5.14.0...v5.14.1) (2025-02-07)


### Bug Fixes

* check for uploaded supporting evidence now works correctly ([#615](https://github.com/dvsa/vol-app/issues/615)) ([ab92844](https://github.com/dvsa/vol-app/commit/ab92844d56bbf9f09b5b5085d1a9519775a59721))

## [5.14.0](https://github.com/dvsa/vol-app/compare/v5.13.1...v5.14.0) (2025-02-06)


### Features

* 5910 - updated dev job schedules ([#561](https://github.com/dvsa/vol-app/issues/561)) ([0dec628](https://github.com/dvsa/vol-app/commit/0dec628250b885cffd22612522bfaf09ffa5a24e))
* 5912 batch cloudwatch dashboard - initial ([#595](https://github.com/dvsa/vol-app/issues/595)) ([2c4f12c](https://github.com/dvsa/vol-app/commit/2c4f12cafa8bf9dde69058cd41d9aa43bb309062))
* 5912 improved monitoring dashboard with additional metrics ([#599](https://github.com/dvsa/vol-app/issues/599)) ([6b76648](https://github.com/dvsa/vol-app/commit/6b76648c7fc80477915ed5bf25f8998719358c57))
* 5950 build logstash container image pipeline ([#548](https://github.com/dvsa/vol-app/issues/548)) ([6e9ab18](https://github.com/dvsa/vol-app/commit/6e9ab186afa29cd9aefe1fd67d5a77c72fb1d68a))
* better approach to versioning etl containers and only building where necessary ([#601](https://github.com/dvsa/vol-app/issues/601)) ([65c8bda](https://github.com/dvsa/vol-app/commit/65c8bda6dca88c1912098c34e98d65f4a5277874))
* compatibility with erru schema 3.4 VOL-5817 ([#576](https://github.com/dvsa/vol-app/issues/576)) ([acd73b1](https://github.com/dvsa/vol-app/commit/acd73b106c68fc26491a713fec9cdb03ffa66b64))
* integrate liquibase runs into CD pipeline ([#553](https://github.com/dvsa/vol-app/issues/553)) ([f434069](https://github.com/dvsa/vol-app/commit/f4340694be60936ade2e0e1545068ae62dd473db))
* run smoke on int first ([#569](https://github.com/dvsa/vol-app/issues/569)) ([e13da65](https://github.com/dvsa/vol-app/commit/e13da657b77b381fd6634dc0aaa018cdee1778bd))
* show success banner on document upload ([#600](https://github.com/dvsa/vol-app/issues/600)) ([0519317](https://github.com/dvsa/vol-app/commit/0519317e429deb415d2083123809113174cbea1f))
* show success banner on document upload ([#608](https://github.com/dvsa/vol-app/issues/608)) ([d380a03](https://github.com/dvsa/vol-app/commit/d380a032954be151f6166feea855cf594b45450f))
* sort liquibase tags ([#606](https://github.com/dvsa/vol-app/issues/606)) ([5d63f45](https://github.com/dvsa/vol-app/commit/5d63f450d6127629c7845282ca6e88f834cb74b5))


### Bug Fixes

* 5588 containers missing tag fix ([#557](https://github.com/dvsa/vol-app/issues/557)) ([08e8d0b](https://github.com/dvsa/vol-app/commit/08e8d0b05c8071932396cb220a396c7c208794b0))
* 5588 missing tag ([#559](https://github.com/dvsa/vol-app/issues/559)) ([8359512](https://github.com/dvsa/vol-app/commit/8359512d0b004c1213d24b4613fe311d3bea6890))
* 5912 batch dashboard widget formatting ([#596](https://github.com/dvsa/vol-app/issues/596)) ([f838316](https://github.com/dvsa/vol-app/commit/f8383167e905520195981becd19fd231033e995a))
* 5912 metric filter name ([#605](https://github.com/dvsa/vol-app/issues/605)) ([57dbe1a](https://github.com/dvsa/vol-app/commit/57dbe1ad34652f4227f4136a444fd4801bd3ffbd))
* add permissions and secrets for prep rollback ([#571](https://github.com/dvsa/vol-app/issues/571)) ([34342d6](https://github.com/dvsa/vol-app/commit/34342d67752292d3f562bf1021035d6e5acb5f69))
* add tf to liquibase step dependencies ([#584](https://github.com/dvsa/vol-app/issues/584)) ([87334b1](https://github.com/dvsa/vol-app/commit/87334b11c576f46f94e7af5e07dbce7c1340ba1e))
* adding check to build-push docker ([#568](https://github.com/dvsa/vol-app/issues/568)) ([e73ab41](https://github.com/dvsa/vol-app/commit/e73ab41943dd8434d411cedf3640129fc4f8b90a))
* another formatting fix ([#598](https://github.com/dvsa/vol-app/issues/598)) ([fb76131](https://github.com/dvsa/vol-app/commit/fb76131c8c7b77043c34067c8664ae4d5433c1e4))
* batch tf issues ([#585](https://github.com/dvsa/vol-app/issues/585)) ([71922e9](https://github.com/dvsa/vol-app/commit/71922e9807c3299d8320e3bbb0457766f0a5ceec))
* better liquibase tagging strategy ([#603](https://github.com/dvsa/vol-app/issues/603)) ([c2157c4](https://github.com/dvsa/vol-app/commit/c2157c450c00a319b325706487810294a5be4099))
* change now secret arn is constructed to fix error seen when runn… ([#575](https://github.com/dvsa/vol-app/issues/575)) ([b596851](https://github.com/dvsa/vol-app/commit/b596851cc65939b36888fa76bf913d0b2b4d27be))
* error handling for registration ([#558](https://github.com/dvsa/vol-app/issues/558)) ([3ff5ad4](https://github.com/dvsa/vol-app/commit/3ff5ad4b1f0c5eda135c1e11a54c1c28b4e5f024))
* error handling for SS registration ([#586](https://github.com/dvsa/vol-app/issues/586)) ([db95037](https://github.com/dvsa/vol-app/commit/db950373bd803364579482dba894aa09d1a6b689))
* fix arn format for db secret ([#612](https://github.com/dvsa/vol-app/issues/612)) ([7963b32](https://github.com/dvsa/vol-app/commit/7963b32724983cd17f9567305671b1089d1c284a))
* fix db arn value in batch job definition ([#610](https://github.com/dvsa/vol-app/issues/610)) ([975e4fc](https://github.com/dvsa/vol-app/commit/975e4fc54f9b14b318004add4069902dde2a89b0))
* formatting of tm birth date on application overview ([#591](https://github.com/dvsa/vol-app/issues/591)) ([f14a88a](https://github.com/dvsa/vol-app/commit/f14a88a7fdf569b2c59eb31972ee7e4b1caec02c))
* incorrect secret arn ([#564](https://github.com/dvsa/vol-app/issues/564)) ([6117b4c](https://github.com/dvsa/vol-app/commit/6117b4c4a7c3043ec50223fe4ba8ffbb1fe7c9d1))
* liquibase job queue and definition tweaks ([#549](https://github.com/dvsa/vol-app/issues/549)) ([4e78843](https://github.com/dvsa/vol-app/commit/4e788437e05e2ba13e926d71a4b4134bc663765c))
* liquibase step dependencies ([#565](https://github.com/dvsa/vol-app/issues/565)) ([90f8dd9](https://github.com/dvsa/vol-app/commit/90f8dd91d1d5349a21d7ce4bae2719a1c884f4e6))
* only build liquibase once per run - submit batch for subsequent 3 ([#587](https://github.com/dvsa/vol-app/issues/587)) ([4f32ef7](https://github.com/dvsa/vol-app/commit/4f32ef75e0b05c72fa0cdac048971b1ae76895cd))
* pass repo secret to called workflow ([#560](https://github.com/dvsa/vol-app/issues/560)) ([e2709c6](https://github.com/dvsa/vol-app/commit/e2709c6a6cb897c3c0e163f8f8dc7af9b8136f0c))
* remove param being passed to workflow_call that was only valid for workflow_dispatch ([#556](https://github.com/dvsa/vol-app/issues/556)) ([e0f8202](https://github.com/dvsa/vol-app/commit/e0f8202c7775b30b1e12d645fba7295d9a4dce40))
* set job command default option ([#592](https://github.com/dvsa/vol-app/issues/592)) ([223ea40](https://github.com/dvsa/vol-app/commit/223ea40c11a453f1e1e9bf67c65b1f9f58962596))
* set share identifier to volapp as advised ([#563](https://github.com/dvsa/vol-app/issues/563)) ([b5fdc14](https://github.com/dvsa/vol-app/commit/b5fdc1440b6cf76912e7fb3f7231b6d0f5355c8e))
* specify scheduling params for liquibase batch job ([#562](https://github.com/dvsa/vol-app/issues/562)) ([3d05d72](https://github.com/dvsa/vol-app/commit/3d05d72c2f42f6612c5ef2ca1ae3dbf0a3f3abdd))
* spelling ([#567](https://github.com/dvsa/vol-app/issues/567)) ([b4f0d58](https://github.com/dvsa/vol-app/commit/b4f0d5871d9e4a5dca605bcb48a4a36a1878eb2f))
* test deployment ([#566](https://github.com/dvsa/vol-app/issues/566)) ([0d53702](https://github.com/dvsa/vol-app/commit/0d53702712be26ab32b2f5d1d947045c86954878))
* try stop liquibase being skipped despite terraform-env-dev completing ([7963b32](https://github.com/dvsa/vol-app/commit/7963b32724983cd17f9567305671b1089d1c284a))
* try stop liquibase being skipped despite terraform-env-dev completing ([#594](https://github.com/dvsa/vol-app/issues/594)) ([f542788](https://github.com/dvsa/vol-app/commit/f5427887243f159b883c048db34a85e1b079187b))
* typo in called workflow filename ([#554](https://github.com/dvsa/vol-app/issues/554)) ([327b833](https://github.com/dvsa/vol-app/commit/327b833a27b708856d4845c2d927522078e3d42f))

## [5.13.1](https://github.com/dvsa/vol-app/compare/v5.13.0...v5.13.1) (2025-01-13)


### Miscellaneous Chores

* release 5.13.1 ([#546](https://github.com/dvsa/vol-app/issues/546)) ([294488c](https://github.com/dvsa/vol-app/commit/294488c6a80d638a5efd0df5baf2d4f284420bd7))

## [5.13.0](https://github.com/dvsa/vol-app/compare/v5.12.1...v5.13.0) (2025-01-10)


### Features

* 5954 liquibase batch job definition ([#537](https://github.com/dvsa/vol-app/issues/537)) ([30c76cb](https://github.com/dvsa/vol-app/commit/30c76cbe8a52e4508aee10eca67663ff50b27826))
* add prerlease check before prod deploy, split regression into selfserve/internal steps ([#534](https://github.com/dvsa/vol-app/issues/534)) ([fee2674](https://github.com/dvsa/vol-app/commit/fee26745cf8a61b061e47d4a2413e778aad0272f))
* **api:** adding OAuth2 setup for INR calls ([#533](https://github.com/dvsa/vol-app/issues/533)) ([5985b43](https://github.com/dvsa/vol-app/commit/5985b43dd8b561f4a67dabfdf428397b56958045))
* RFC on proposed release-please config changes, to support RC releases up to PREP ([#524](https://github.com/dvsa/vol-app/issues/524)) ([30e09c6](https://github.com/dvsa/vol-app/commit/30e09c653c3265eeb9bacbcead9393d8b1792ca8))


### Bug Fixes

* change extra places where spellchecker language not defaulting to en_GB VOL-5907 ([#532](https://github.com/dvsa/vol-app/issues/532)) ([34e2c7f](https://github.com/dvsa/vol-app/commit/34e2c7fe54f77c863355e2049d91119672c91652))
* fixes path string being added to CSV uploaded/emailed to dft ([#538](https://github.com/dvsa/vol-app/issues/538)) ([4972164](https://github.com/dvsa/vol-app/commit/497216480b93e31ca938a44244b886e107d3e8b7))
* operator admin checks now account for disabled users VOL-5959 ([#528](https://github.com/dvsa/vol-app/issues/528)) ([b1096ab](https://github.com/dvsa/vol-app/commit/b1096abef2d4b20905c029eadb46a0772b77dddc))
* penalty info now displayed for erru cases VOL-5976 ([#536](https://github.com/dvsa/vol-app/issues/536)) ([bc8ecf3](https://github.com/dvsa/vol-app/commit/bc8ecf3b821e2a1de3057cc106b93e5ba1e065b1))
* remove &lt;/p&gt; being added to end of usernames ([#521](https://github.com/dvsa/vol-app/issues/521)) ([635cefe](https://github.com/dvsa/vol-app/commit/635cefea83f7f84cc64ec3d40b584e9c58968a88))
* remove conditionals ([#541](https://github.com/dvsa/vol-app/issues/541)) ([3f931e8](https://github.com/dvsa/vol-app/commit/3f931e879139b4d3a44a9ff09c7f000ab6b654e0))
* secret arn ([#539](https://github.com/dvsa/vol-app/issues/539)) ([8121f82](https://github.com/dvsa/vol-app/commit/8121f8248342b5fe220dab0b1a5445828c04f4e4))
* snyk scanning and errors fixed ([#523](https://github.com/dvsa/vol-app/issues/523)) ([b698d12](https://github.com/dvsa/vol-app/commit/b698d12bb1f14734ecbededf4fb6a1e15c36a129))
* validation added when loading safety inspectors VOL-5982 ([#542](https://github.com/dvsa/vol-app/issues/542)) ([2df7d1a](https://github.com/dvsa/vol-app/commit/2df7d1aa128cb29aa634bf86937b2b25f482bdb4))
* vol 5955 operators no admin role toggle off ([#531](https://github.com/dvsa/vol-app/issues/531)) ([bc869e2](https://github.com/dvsa/vol-app/commit/bc869e2dc1f6b15ab0be577b9712ec9521ccecf9))

## [5.12.1](https://github.com/dvsa/vol-app/compare/v5.12.0...v5.12.1) (2024-12-18)


### Features

* get token for olcs-etl checkout from new github app ([#514](https://github.com/dvsa/vol-app/issues/514)) ([db9a36d](https://github.com/dvsa/vol-app/commit/db9a36da6ea9c662065be0e35c6f9b1cd6da6b78))


### Bug Fixes

* add liquibase repo to ecr ([#516](https://github.com/dvsa/vol-app/issues/516)) ([9f7fc59](https://github.com/dvsa/vol-app/commit/9f7fc59a62f03b200e2d407ef769b86cddaa3996))
* correct email address in TC registration emails VOL-5963 ([#517](https://github.com/dvsa/vol-app/issues/517)) ([3b61cf1](https://github.com/dvsa/vol-app/commit/3b61cf105111dbc69ead5e1b2480a676c8678f56))


### Miscellaneous Chores

* release 5.12.1 ([#520](https://github.com/dvsa/vol-app/issues/520)) ([6d46ad4](https://github.com/dvsa/vol-app/commit/6d46ad45372563e60d3c34ac5bbc509467a7d658))

## [5.12.0](https://github.com/dvsa/vol-app/compare/v5.11.0...v5.12.0) (2024-12-16)


### Features

* added files for ERRU version 3.4 VOL-5800 ([#504](https://github.com/dvsa/vol-app/issues/504)) ([a3bdc1b](https://github.com/dvsa/vol-app/commit/a3bdc1b63bde4b23cfdd2526c1c6a21f1b33dceb))
* liquibase runs in containerised environments via aws batch. WIP ([#496](https://github.com/dvsa/vol-app/issues/496)) ([13f85f8](https://github.com/dvsa/vol-app/commit/13f85f8d194ad7172ef77ef15cc452af6167ac83))
* parameterise etl ref ([#513](https://github.com/dvsa/vol-app/issues/513)) ([ba1ee1f](https://github.com/dvsa/vol-app/commit/ba1ee1fbcaff6fffc7f194da2a4bc3aca973be3d))
* vol-5955 operators no admin role ([#512](https://github.com/dvsa/vol-app/issues/512)) ([9547b67](https://github.com/dvsa/vol-app/commit/9547b672bf0cdb62da0b0646eb208c0536eeb3ac))


### Bug Fixes

* 5936 lb toggle on ecs service ([#494](https://github.com/dvsa/vol-app/issues/494)) ([b6f0894](https://github.com/dvsa/vol-app/commit/b6f0894ad5b31e8e28f2f29a41a874e849e8fb81))
* default language for spellcheck to en_GB ([#482](https://github.com/dvsa/vol-app/issues/482)) ([22cb471](https://github.com/dvsa/vol-app/commit/22cb4714301f207fc3e2c744e754f5bd153e6d01))
* fix null previous image tags being provided to rollback step ([#481](https://github.com/dvsa/vol-app/issues/481)) ([909e697](https://github.com/dvsa/vol-app/commit/909e697f690f7eb18cbb59ce7f2bc1c7ad9750c0))
* liquibase workflow parameters ([#510](https://github.com/dvsa/vol-app/issues/510)) ([a32d688](https://github.com/dvsa/vol-app/commit/a32d6883a64bb3584e79e2d9387dbe1c36f5816e))
* pi records without a case no longer throw errors VOL-5297 ([#499](https://github.com/dvsa/vol-app/issues/499)) ([5b01069](https://github.com/dvsa/vol-app/commit/5b01069b92ab1ab3015a9c64aeb96de2234efb0b))
* replace inr/natreg config placeholders ([#497](https://github.com/dvsa/vol-app/issues/497)) ([2b7d1a6](https://github.com/dvsa/vol-app/commit/2b7d1a6dec3f2644967d07bd819d0a4597fce325))
* simplify dockerfile stages and etl checkout ([#511](https://github.com/dvsa/vol-app/issues/511)) ([6dfe2e7](https://github.com/dvsa/vol-app/commit/6dfe2e7c47ec243afa8e4cd55c667a53840149ef))
* terms and conditions link populated on TC journey VOL-5943 ([#498](https://github.com/dvsa/vol-app/issues/498)) ([7d29ff6](https://github.com/dvsa/vol-app/commit/7d29ff612d6ca0049a95ff18eccbbaa625897751))
* vol 5955 transport consultant bug ([#507](https://github.com/dvsa/vol-app/issues/507)) ([04461a2](https://github.com/dvsa/vol-app/commit/04461a2c6fa705c3b79b634eb086c49c71e4c2af))

## [5.11.0](https://github.com/dvsa/vol-app/compare/v5.10.2...v5.11.0) (2024-11-29)


### Features

* 5259 create prep environment ([#432](https://github.com/dvsa/vol-app/issues/432)) ([f7c7c7b](https://github.com/dvsa/vol-app/commit/f7c7c7bfdfaf27f564710e52679badf01089efe1))

## [5.10.2](https://github.com/dvsa/vol-app/compare/v5.10.1...v5.10.2) (2024-11-29)


### Bug Fixes

* internal to use previous auth package for now VOL-5896 ([#491](https://github.com/dvsa/vol-app/issues/491)) ([9f63591](https://github.com/dvsa/vol-app/commit/9f63591d9f8e5622435e26296d14a9d79a69b5b1))
* trust policies for PR ([#488](https://github.com/dvsa/vol-app/issues/488)) ([e064bdf](https://github.com/dvsa/vol-app/commit/e064bdfb707284fa5983c1f15c0c7244f0466543))

## [5.10.1](https://github.com/dvsa/vol-app/compare/v5.10.0...v5.10.1) (2024-11-29)


### Bug Fixes

* added policy for jenkins to access asset bucket ([#476](https://github.com/dvsa/vol-app/issues/476)) ([2a4309b](https://github.com/dvsa/vol-app/commit/2a4309bd8e2c7a097348f779da4b230b97f2237f))
* assets bucket policy ([#485](https://github.com/dvsa/vol-app/issues/485)) ([9e6a459](https://github.com/dvsa/vol-app/commit/9e6a459b662bd54ab4d45b4f48a251ce14647e39))
* list bucket policy on assets bucket ([#486](https://github.com/dvsa/vol-app/issues/486)) ([e83835c](https://github.com/dvsa/vol-app/commit/e83835c1035756383628e139c065e5f901a58a41))
* vol assets bucket ([#478](https://github.com/dvsa/vol-app/issues/478)) ([e28b505](https://github.com/dvsa/vol-app/commit/e28b505375e4c6883074d00a628bac67763d0e45))
* vol assets bucket role policy ([#484](https://github.com/dvsa/vol-app/issues/484)) ([9f6aa18](https://github.com/dvsa/vol-app/commit/9f6aa187a2e425caf60331a1e7631e8360877e0a))

## [5.10.0](https://github.com/dvsa/vol-app/compare/v5.9.4-alpha.1...v5.10.0) (2024-11-26)

### Features

* 5261 provision prod account ([#431](https://github.com/dvsa/vol-app/issues/431)) ([1de9af3](https://github.com/dvsa/vol-app/commit/1de9af35213a1a0e6509105fd33c4a8285b16998))
* add 2 new item to decision list, hide old one from dropdown but leave in refdata table for old records ([#453](https://github.com/dvsa/vol-app/issues/453)) ([9c0ec62](https://github.com/dvsa/vol-app/commit/9c0ec62d17b5fccfb5ddc11faddb69fb1a6b17af))
* add prep test stage ([#429](https://github.com/dvsa/vol-app/issues/429)) ([7360163](https://github.com/dvsa/vol-app/commit/7360163b55812adedb7894f9ddf88efeb8046d1d))
* apply prep account ([#463](https://github.com/dvsa/vol-app/issues/463)) ([336478a](https://github.com/dvsa/vol-app/commit/336478a9fa081d3fbde315b682864ff88eca65ae))
* bump govuk-frontend to 5.7.1 (royal coat of arms) ([#422](https://github.com/dvsa/vol-app/issues/422)) ([bb460ce](https://github.com/dvsa/vol-app/commit/bb460ceb19ce1234409819164c2df8d5d92eec0a))
* bumped php-govuk-account for did document support ([#424](https://github.com/dvsa/vol-app/issues/424)) ([58c503d](https://github.com/dvsa/vol-app/commit/58c503de8c3ff9baaac267da24169acf90cea542))
* e2e test runs after deploy, rollback in unsuccessful in int ([#402](https://github.com/dvsa/vol-app/issues/402)) ([145009a](https://github.com/dvsa/vol-app/commit/145009a38432ca86fc4311a30025ef47357d3a48))
* integrate doctrine migrations vol 5793 ([#420](https://github.com/dvsa/vol-app/issues/420)) ([bcaeab0](https://github.com/dvsa/vol-app/commit/bcaeab0480391d685fc3965dce777ff698b6fb63))
* permission fixes, improve permission tests, facilitate check for last op admin user VOL-4718 VOL-5796 ([#458](https://github.com/dvsa/vol-app/issues/458)) ([990f446](https://github.com/dvsa/vol-app/commit/990f446a5082bc7773ed8f17555533bfd3d874fc))
* use deploy-environment workflow for int rollback. ([#421](https://github.com/dvsa/vol-app/issues/421)) ([e70824e](https://github.com/dvsa/vol-app/commit/e70824e2a1bbf19deaa2c796cda44718b5efb77f))
* welcome page for external users with terms and conditions VOL-5664 ([#419](https://github.com/dvsa/vol-app/issues/419)) ([e4a5102](https://github.com/dvsa/vol-app/commit/e4a5102e7fc278338d0ac460a7afaf323f26c106))


### Bug Fixes

* 5261 role privileges ([#440](https://github.com/dvsa/vol-app/issues/440)) ([c3966da](https://github.com/dvsa/vol-app/commit/c3966dafca8e5b87bcea3a42bfd692f734a79a4e))
* change defualt `allowEmail` to 1 ([#428](https://github.com/dvsa/vol-app/issues/428)) ([4884242](https://github.com/dvsa/vol-app/commit/4884242b0dbad531af14682983f2ccf62010f547))
* give e22 tests requisite permissions ([#405](https://github.com/dvsa/vol-app/issues/405)) ([fb2330b](https://github.com/dvsa/vol-app/commit/fb2330bc01aad2d0300c70d7a5b6d4e34241af5a))
* only op-tc are affected by the submit app/var block op-adm check ([#447](https://github.com/dvsa/vol-app/issues/447)) ([4ce6321](https://github.com/dvsa/vol-app/commit/4ce632119fbe2b354c9f956f2fdb30647ef041d9))
* place explicit dependency between service and cluster ([#435](https://github.com/dvsa/vol-app/issues/435)) ([b00e969](https://github.com/dvsa/vol-app/commit/b00e9694afb985ee576ebef9bb53dbeb4c3d8b01))
* properly call reuseable workflow in test-dev and test-int ([#404](https://github.com/dvsa/vol-app/issues/404)) ([bdc9155](https://github.com/dvsa/vol-app/commit/bdc9155776dcebc42bbac48b406a35ce2e76e12a))
* reinstate transport manager ability to have TC role ([#465](https://github.com/dvsa/vol-app/issues/465)) ([fd9f8a5](https://github.com/dvsa/vol-app/commit/fd9f8a516ae7287b38d6d88f8626a9b741141540))
* remove healthcheck wait conditions ([#437](https://github.com/dvsa/vol-app/issues/437)) ([b6ea3c1](https://github.com/dvsa/vol-app/commit/b6ea3c14774b08fbe121e17bca2946c83588c5a3))
* remove placeholders that have been removed from paramstore - followup ticket will assess if config blocks can go too ([#466](https://github.com/dvsa/vol-app/issues/466)) ([41f8333](https://github.com/dvsa/vol-app/commit/41f8333331316e7c9001d853c74404c02876b4ca))
* temporary removal of check for operator admin login ([#423](https://github.com/dvsa/vol-app/issues/423)) ([2c3e25c](https://github.com/dvsa/vol-app/commit/2c3e25cd484220279badc5284d25a4cb0c93bb1b))
* tests called specifying environment ([#439](https://github.com/dvsa/vol-app/issues/439)) ([e4503ed](https://github.com/dvsa/vol-app/commit/e4503ed452a16514fe8c4ba767eaeb70893861af))
* tweak deployment approaches ([#438](https://github.com/dvsa/vol-app/issues/438)) ([985aaae](https://github.com/dvsa/vol-app/commit/985aaae1ab1b6f6f01cc13c01418e6d30fb4d9b7))
* Update dependency that had sub-dependency with security vuln ([#434](https://github.com/dvsa/vol-app/issues/434)) ([86179ed](https://github.com/dvsa/vol-app/commit/86179ed1ef79b90ac29bc272e0b9ee22efeff992))
* upgrade autoprefixer from 10.4.19 to 10.4.20 ([#397](https://github.com/dvsa/vol-app/issues/397)) ([1fdc262](https://github.com/dvsa/vol-app/commit/1fdc262aaac492828c30cecd7dff5654d5488d9f))
* use aws trivy java db registry avoid ratelimits ([#408](https://github.com/dvsa/vol-app/issues/408)) ([aab2c92](https://github.com/dvsa/vol-app/commit/aab2c92fe0544b3d7f436b1e06f7a9d51a82a4e6))


### Miscellaneous Chores

* release 5.10.0 ([#474](https://github.com/dvsa/vol-app/issues/474)) ([321c7e7](https://github.com/dvsa/vol-app/commit/321c7e71216eaa9833b8215e671ff24be0d186ab))


## [5.9.4-alpha.1](https://github.com/dvsa/vol-app/compare/v5.9.0...v5.9.4-alpha.1) (2024-11-25)


### Features

* 5261 provision prod account ([#431](https://github.com/dvsa/vol-app/issues/431)) ([1de9af3](https://github.com/dvsa/vol-app/commit/1de9af35213a1a0e6509105fd33c4a8285b16998))
* add 2 new item to decision list, hide old one from dropdown but leave in refdata table for old records ([#453](https://github.com/dvsa/vol-app/issues/453)) ([9c0ec62](https://github.com/dvsa/vol-app/commit/9c0ec62d17b5fccfb5ddc11faddb69fb1a6b17af))
* add prep test stage ([#429](https://github.com/dvsa/vol-app/issues/429)) ([7360163](https://github.com/dvsa/vol-app/commit/7360163b55812adedb7894f9ddf88efeb8046d1d))
* apply prep account ([#463](https://github.com/dvsa/vol-app/issues/463)) ([336478a](https://github.com/dvsa/vol-app/commit/336478a9fa081d3fbde315b682864ff88eca65ae))
* bump govuk-frontend to 5.7.1 (royal coat of arms) ([#422](https://github.com/dvsa/vol-app/issues/422)) ([bb460ce](https://github.com/dvsa/vol-app/commit/bb460ceb19ce1234409819164c2df8d5d92eec0a))
* bumped php-govuk-account for did document support ([#424](https://github.com/dvsa/vol-app/issues/424)) ([58c503d](https://github.com/dvsa/vol-app/commit/58c503de8c3ff9baaac267da24169acf90cea542))
* e2e test runs after deploy, rollback in unsuccessful in int ([#402](https://github.com/dvsa/vol-app/issues/402)) ([145009a](https://github.com/dvsa/vol-app/commit/145009a38432ca86fc4311a30025ef47357d3a48))
* integrate doctrine migrations vol 5793 ([#420](https://github.com/dvsa/vol-app/issues/420)) ([bcaeab0](https://github.com/dvsa/vol-app/commit/bcaeab0480391d685fc3965dce777ff698b6fb63))
* permission fixes, improve permission tests, facilitate check for last op admin user VOL-4718 VOL-5796 ([#458](https://github.com/dvsa/vol-app/issues/458)) ([990f446](https://github.com/dvsa/vol-app/commit/990f446a5082bc7773ed8f17555533bfd3d874fc))
* use deploy-environment workflow for int rollback. ([#421](https://github.com/dvsa/vol-app/issues/421)) ([e70824e](https://github.com/dvsa/vol-app/commit/e70824e2a1bbf19deaa2c796cda44718b5efb77f))
* welcome page for external users with terms and conditions VOL-5664 ([#419](https://github.com/dvsa/vol-app/issues/419)) ([e4a5102](https://github.com/dvsa/vol-app/commit/e4a5102e7fc278338d0ac460a7afaf323f26c106))


### Bug Fixes

* 5261 role privileges ([#440](https://github.com/dvsa/vol-app/issues/440)) ([c3966da](https://github.com/dvsa/vol-app/commit/c3966dafca8e5b87bcea3a42bfd692f734a79a4e))
* change defualt `allowEmail` to 1 ([#428](https://github.com/dvsa/vol-app/issues/428)) ([4884242](https://github.com/dvsa/vol-app/commit/4884242b0dbad531af14682983f2ccf62010f547))
* give e22 tests requisite permissions ([#405](https://github.com/dvsa/vol-app/issues/405)) ([fb2330b](https://github.com/dvsa/vol-app/commit/fb2330bc01aad2d0300c70d7a5b6d4e34241af5a))
* only op-tc are affected by the submit app/var block op-adm check ([#447](https://github.com/dvsa/vol-app/issues/447)) ([4ce6321](https://github.com/dvsa/vol-app/commit/4ce632119fbe2b354c9f956f2fdb30647ef041d9))
* place explicit dependency between service and cluster ([#435](https://github.com/dvsa/vol-app/issues/435)) ([b00e969](https://github.com/dvsa/vol-app/commit/b00e9694afb985ee576ebef9bb53dbeb4c3d8b01))
* properly call reuseable workflow in test-dev and test-int ([#404](https://github.com/dvsa/vol-app/issues/404)) ([bdc9155](https://github.com/dvsa/vol-app/commit/bdc9155776dcebc42bbac48b406a35ce2e76e12a))
* reinstate transport manager ability to have TC role ([#465](https://github.com/dvsa/vol-app/issues/465)) ([fd9f8a5](https://github.com/dvsa/vol-app/commit/fd9f8a516ae7287b38d6d88f8626a9b741141540))
* remove healthcheck wait conditions ([#437](https://github.com/dvsa/vol-app/issues/437)) ([b6ea3c1](https://github.com/dvsa/vol-app/commit/b6ea3c14774b08fbe121e17bca2946c83588c5a3))
* remove placeholders that have been removed from paramstore - followup ticket will assess if config blocks can go too ([#466](https://github.com/dvsa/vol-app/issues/466)) ([41f8333](https://github.com/dvsa/vol-app/commit/41f8333331316e7c9001d853c74404c02876b4ca))
* temporary removal of check for operator admin login ([#423](https://github.com/dvsa/vol-app/issues/423)) ([2c3e25c](https://github.com/dvsa/vol-app/commit/2c3e25cd484220279badc5284d25a4cb0c93bb1b))
* tests called specifying environment ([#439](https://github.com/dvsa/vol-app/issues/439)) ([e4503ed](https://github.com/dvsa/vol-app/commit/e4503ed452a16514fe8c4ba767eaeb70893861af))
* tweak deployment approaches ([#438](https://github.com/dvsa/vol-app/issues/438)) ([985aaae](https://github.com/dvsa/vol-app/commit/985aaae1ab1b6f6f01cc13c01418e6d30fb4d9b7))
* Update dependency that had sub-dependency with security vuln ([#434](https://github.com/dvsa/vol-app/issues/434)) ([86179ed](https://github.com/dvsa/vol-app/commit/86179ed1ef79b90ac29bc272e0b9ee22efeff992))
* upgrade autoprefixer from 10.4.19 to 10.4.20 ([#397](https://github.com/dvsa/vol-app/issues/397)) ([1fdc262](https://github.com/dvsa/vol-app/commit/1fdc262aaac492828c30cecd7dff5654d5488d9f))
* use aws trivy java db registry avoid ratelimits ([#408](https://github.com/dvsa/vol-app/issues/408)) ([aab2c92](https://github.com/dvsa/vol-app/commit/aab2c92fe0544b3d7f436b1e06f7a9d51a82a4e6))


### Miscellaneous Chores

* bump ([#473](https://github.com/dvsa/vol-app/issues/473)) ([da2d9a0](https://github.com/dvsa/vol-app/commit/da2d9a0775f9c4044aa2fc20073dfea0df4501fd))

## [5.9.0](https://github.com/dvsa/vol-app/compare/v5.8.2...v5.9.0) (2024-10-17)


### Features

* 5809 batch alarm dead letter queue ([#387](https://github.com/dvsa/vol-app/issues/387)) ([258431c](https://github.com/dvsa/vol-app/commit/258431c107b8dbc7cc7e6caa1d53e3149db2af58))
* 5809 batch alarm dlq module ([#388](https://github.com/dvsa/vol-app/issues/388)) ([1637fa9](https://github.com/dvsa/vol-app/commit/1637fa9dc3c087ce7ffe004889dbb93a1f9f9428))
* 5809 batch alarm email testing ([#377](https://github.com/dvsa/vol-app/issues/377)) ([2ecbd09](https://github.com/dvsa/vol-app/commit/2ecbd09873b7cdf262e0db83fdb6e5282def5715))
* add `Consultant Administrator` option to add users page ([#363](https://github.com/dvsa/vol-app/issues/363)) ([9703d68](https://github.com/dvsa/vol-app/commit/9703d68f4dab2111f38f9566d6162648d7ca22ed))
* cannot sign declaration unless op-adm for org has logged in ([#364](https://github.com/dvsa/vol-app/issues/364)) ([47e31e4](https://github.com/dvsa/vol-app/commit/47e31e42ba9ea1a04bd36f4332ca5e0f7e20f513))
* create monitoring in cloudwatch for aws batch failures ([#367](https://github.com/dvsa/vol-app/issues/367)) ([58c076c](https://github.com/dvsa/vol-app/commit/58c076c8cd203edd165855d8d360703a9f1df168))
* operator self-registration revamp post consultant toggle ([#375](https://github.com/dvsa/vol-app/issues/375)) ([cf3f117](https://github.com/dvsa/vol-app/commit/cf3f1179ce83ccd8f5e55b1dd8b2e87c42fc77a3))
* Update DataGovUkExport.php to upload to S3 bucket. ([#357](https://github.com/dvsa/vol-app/issues/357)) ([3414573](https://github.com/dvsa/vol-app/commit/34145736d0ba78b7f9142fe2bb0ec89ab09670d8))


### Bug Fixes

* 5809 batch alarm rule names ([#374](https://github.com/dvsa/vol-app/issues/374)) ([1168502](https://github.com/dvsa/vol-app/commit/1168502af325b0e36831e1438bc0c0ec21cd91ad))
* 5809 batch alarms topic policy ([#392](https://github.com/dvsa/vol-app/issues/392)) ([65c86e4](https://github.com/dvsa/vol-app/commit/65c86e4ef8562187a0c6d0d35e78cb3c87342c1d))
* add/manage user TC role hidden when TC toggle disabled ([#393](https://github.com/dvsa/vol-app/issues/393)) ([02aa445](https://github.com/dvsa/vol-app/commit/02aa445fea1ca7d98e5e9f7644d0db1854129175))
* added missing subheading for operator self registration ([#379](https://github.com/dvsa/vol-app/issues/379)) ([045ce36](https://github.com/dvsa/vol-app/commit/045ce36472f1251409be8c0bfd3fc7c9d8415bff))
* Operator representation registration form radio options switched ([#355](https://github.com/dvsa/vol-app/issues/355)) ([2984dde](https://github.com/dvsa/vol-app/commit/2984dde08ac191cc7f2412d8b8be274365ccf91c))
* sanitize the returned version - dont return string with slashes in ([#366](https://github.com/dvsa/vol-app/issues/366)) ([7d13277](https://github.com/dvsa/vol-app/commit/7d13277045a9bf957415f56e3e8aefa9e3ba6fa1))
* Two methods in DataGovUkExport did not call new parent uploadToS3 method. ([#378](https://github.com/dvsa/vol-app/issues/378)) ([d4b8b9f](https://github.com/dvsa/vol-app/commit/d4b8b9f8fb95c36069cd6934cec66b690b8a1501))
* updated businessType label for register for operator to have its own translation key ([#362](https://github.com/dvsa/vol-app/issues/362)) ([8918d18](https://github.com/dvsa/vol-app/commit/8918d185013c0725163c16c8266cdd3022231f3e))

## [5.8.2](https://github.com/dvsa/vol-app/compare/v5.8.1...v5.8.2) (2024-09-25)


### Bug Fixes

* bring button fix in via updated common dep ([#354](https://github.com/dvsa/vol-app/issues/354)) ([94a35c7](https://github.com/dvsa/vol-app/commit/94a35c7aee9cf731e82efef9d4b7e522914160c4))
* External search form button mis-alignment ([#352](https://github.com/dvsa/vol-app/issues/352)) ([2527e3c](https://github.com/dvsa/vol-app/commit/2527e3ceba39e68698f249696202b9efb5fc1af7))

## [5.8.1](https://github.com/dvsa/vol-app/compare/v5.8.0...v5.8.1) (2024-09-25)


### Bug Fixes

* Check records are actually related to an Operating Centre before accesing that property. ([#347](https://github.com/dvsa/vol-app/issues/347)) ([822ce06](https://github.com/dvsa/vol-app/commit/822ce063d0bce029e577ece8ca64c452c55ad9d5))
* Ensure filter button is rendered at the end of the filter form. ([#350](https://github.com/dvsa/vol-app/issues/350)) ([5dec8c9](https://github.com/dvsa/vol-app/commit/5dec8c97401d89496d5b0608931ad9409dec131c))
* Ensure filter button is rendered at the end of the filter form. Bump Common to pull in a fox on a shared form ([#349](https://github.com/dvsa/vol-app/issues/349)) ([b409c62](https://github.com/dvsa/vol-app/commit/b409c622c7c3d15de7d942fa337718ecfb66e11f))
* External search form button mis-alignment ([#351](https://github.com/dvsa/vol-app/issues/351)) ([32637e9](https://github.com/dvsa/vol-app/commit/32637e900df0e32ec9fc445b83c1a08c229de321))
* removes form__action field from failed postcode lookups ([#341](https://github.com/dvsa/vol-app/issues/341)) ([c1bca49](https://github.com/dvsa/vol-app/commit/c1bca491136b1de388c9346a870eb23b77ad4d8a))
* Resolves vehicle search being accessible incorrectly to logged out users ([#348](https://github.com/dvsa/vol-app/issues/348)) ([05e8d21](https://github.com/dvsa/vol-app/commit/05e8d21fd7c818bbc3559c965bf8155910576aff))

## [5.8.0](https://github.com/dvsa/vol-app/compare/v5.7.0...v5.8.0) (2024-09-19)


### Features

* add `ignore-platform-reqs` option to local refresh Composer ([#264](https://github.com/dvsa/vol-app/issues/264)) ([55d819a](https://github.com/dvsa/vol-app/commit/55d819a8d66c49ad3076cc5e9a098178d12f18fb))
* add e2e tests to cd dev int vol 5263 ([#322](https://github.com/dvsa/vol-app/issues/322)) ([fea08e8](https://github.com/dvsa/vol-app/commit/fea08e899d9e6feb44d8f791463c9ab0f2c177f4))
* add e2e tests to cd dev int vol 5263 ([#322](https://github.com/dvsa/vol-app/issues/322)) ([#323](https://github.com/dvsa/vol-app/issues/323)) ([d98fb7d](https://github.com/dvsa/vol-app/commit/d98fb7df6ae06217540fb2adb04ab7f8421b08ff))
* Add e2esmoke and full regression to workflow (WIP) ([#321](https://github.com/dvsa/vol-app/issues/321)) ([e0090fa](https://github.com/dvsa/vol-app/commit/e0090fa622c95f69aa84b96273c8b3895a5e00be))
* add Elasticache as session save handler ([#304](https://github.com/dvsa/vol-app/issues/304)) ([20df1db](https://github.com/dvsa/vol-app/commit/20df1dbe87dc0fbc5d30afe53563225cc9f7fbf5))
* add LDAP adapter (dvsa/olcs-backend[#210](https://github.com/dvsa/vol-app/issues/210)) ([f1b64c0](https://github.com/dvsa/vol-app/commit/f1b64c03bf3c1e55072e2d7da3693b96c2a55fe6))
* add local refresh script ([#198](https://github.com/dvsa/vol-app/issues/198)) ([4c597f5](https://github.com/dvsa/vol-app/commit/4c597f51c0589300c11757b39135cc263319a0f1))
* add mailpit container to compose stack and update docs to mention it. ([#271](https://github.com/dvsa/vol-app/issues/271)) ([1b6f0e3](https://github.com/dvsa/vol-app/commit/1b6f0e3cb200ad63ee92d8e0a8c57343c2ec4cad))
* bump common dep minimum version ([#336](https://github.com/dvsa/vol-app/issues/336)) ([d9517b7](https://github.com/dvsa/vol-app/commit/d9517b71e669c2146d4f9b3bd796458fb083a1a8))
* bump common dependency ([#269](https://github.com/dvsa/vol-app/issues/269)) ([4c89f3b](https://github.com/dvsa/vol-app/commit/4c89f3b7b7cf44902df8b74685b57466e3307662))
* change the continuation information email templates to use translation key. ([#286](https://github.com/dvsa/vol-app/issues/286)) ([b243853](https://github.com/dvsa/vol-app/commit/b2438530e9ffba9642015e6f3bb9608f0fa5298b))
* **docker:** exclude `/healthcheck` from access logs ([#279](https://github.com/dvsa/vol-app/issues/279)) ([f2b889e](https://github.com/dvsa/vol-app/commit/f2b889e6e7577f371ee9a533dfc1e86243ab19a2))
* **docker:** tweak PHP-FPM process manager values ([#278](https://github.com/dvsa/vol-app/issues/278)) ([f9e9916](https://github.com/dvsa/vol-app/commit/f9e9916684acf65ef30de5c2d17832fbeb9cedf0))
* **docker:** update PHP-FPM config ([#291](https://github.com/dvsa/vol-app/issues/291)) ([89da3a8](https://github.com/dvsa/vol-app/commit/89da3a8c5c7a9e2c9e73fbd32e4a352eea4819c7))
* expand list of licence and application statuses included in messaging dropdown ([#285](https://github.com/dvsa/vol-app/issues/285)) ([cfa8a36](https://github.com/dvsa/vol-app/commit/cfa8a363a03fbe9bb9e28bd54d6ae68cfdf0dd4a))
* externalise application log level ([#263](https://github.com/dvsa/vol-app/issues/263)) ([309edb8](https://github.com/dvsa/vol-app/commit/309edb813ccb0592d65c81122e69bc182b2c47ef))
* full CD, change in app/cdn ([#325](https://github.com/dvsa/vol-app/issues/325)) ([554f722](https://github.com/dvsa/vol-app/commit/554f7225e620532bf29d20c44289935b71476f36))
* isolated e2e test workflow to verify params/outputs etc ([#332](https://github.com/dvsa/vol-app/issues/332)) ([5a2e10d](https://github.com/dvsa/vol-app/commit/5a2e10d79e0fe5df5e9ce83be7556a1ff46515e1))
* remove send by post radio ([#317](https://github.com/dvsa/vol-app/issues/317)) ([4f45ba8](https://github.com/dvsa/vol-app/commit/4f45ba86eef3b4d4eb8595f57b8c2a11b2bd95cc))
* **terraform:** allow traffic routing to be controlled by boolean ([#241](https://github.com/dvsa/vol-app/issues/241)) ([74f3af5](https://github.com/dvsa/vol-app/commit/74f3af596e73079a7bdfd538cc3a37f1f142a26b))
* update local refresh script ([#258](https://github.com/dvsa/vol-app/issues/258)) ([f8c169e](https://github.com/dvsa/vol-app/commit/f8c169e9ad97d0b4c0ecae2c978cdb65f386361a))
* VOL-5239 create transport consultant reg journey ([#259](https://github.com/dvsa/vol-app/issues/259)) ([169d5a1](https://github.com/dvsa/vol-app/commit/169d5a1d7303ac650720e46d97ba065d342b2b65))
* VOL-5305 create transport consultant role ([#249](https://github.com/dvsa/vol-app/issues/249)) ([c12d621](https://github.com/dvsa/vol-app/commit/c12d6214a8796c65ab37cde5efd05c4e3e439458))
* VOL-5536 update addresses for Quarry House ([#284](https://github.com/dvsa/vol-app/issues/284)) ([61c4f10](https://github.com/dvsa/vol-app/commit/61c4f103d6b3be6c7bf56e4bdea0f7f11f748098))


### Bug Fixes

* alter CDN module to create public record rather than private ([#308](https://github.com/dvsa/vol-app/issues/308)) ([ab6895b](https://github.com/dvsa/vol-app/commit/ab6895b1e0dea0bfab63e1ca175a42f661acfd63))
* **api:** add status code to content store file uploader log ([#280](https://github.com/dvsa/vol-app/issues/280)) ([3209a44](https://github.com/dvsa/vol-app/commit/3209a44a15a493732dfa32276f646a94096828eb))
* **api:** fix the local register journey while using LDAP ([#303](https://github.com/dvsa/vol-app/issues/303)) ([2791b9c](https://github.com/dvsa/vol-app/commit/2791b9c1351a17981b6b9266fa2fa90818c1bf9f))
* **api:** handle errors better in `WebDavClient.php` ([#283](https://github.com/dvsa/vol-app/issues/283)) ([e8e1933](https://github.com/dvsa/vol-app/commit/e8e19332b046399d5e1069707cb4d6fc4f237ee6))
* bump `dvsa/laminas-config-cloud-parameters` and fix cast config ([#290](https://github.com/dvsa/vol-app/issues/290)) ([db1fcdd](https://github.com/dvsa/vol-app/commit/db1fcdd51a28c74e132352c8df43ece3f2f4038a))
* bus reg letters not generating on some Grants ([#306](https://github.com/dvsa/vol-app/issues/306)) ([59a4007](https://github.com/dvsa/vol-app/commit/59a4007dac4d549c007a45e919045fd809d4fdb5))
* cast log level params to int to fix CPMS error ([#288](https://github.com/dvsa/vol-app/issues/288)) ([8c9ae97](https://github.com/dvsa/vol-app/commit/8c9ae976e38e093893b70edada6ff0a663da8696))
* Cast str to int to satisfy typing on cpms client ([#282](https://github.com/dvsa/vol-app/issues/282)) ([1116488](https://github.com/dvsa/vol-app/commit/11164881890464d2fc6ec31897b48302b72f99a8))
* Cater for some "attached_to" CU fields being null in the DB. ([#337](https://github.com/dvsa/vol-app/issues/337)) ([6b46419](https://github.com/dvsa/vol-app/commit/6b4641974a686098e12855f589d7984eaa149462))
* **cdn:** exclude dependency from uglification causing errors with jQuery 3 ([#239](https://github.com/dvsa/vol-app/issues/239)) ([758c5d1](https://github.com/dvsa/vol-app/commit/758c5d1790b931a009c3f068a70c07363783b830))
* **cdn:** remove unused asset files ([#257](https://github.com/dvsa/vol-app/issues/257)) ([56a5db3](https://github.com/dvsa/vol-app/commit/56a5db3689121a8042f29da65efb82d93058e3f3))
* disable events in developer tools ([#267](https://github.com/dvsa/vol-app/issues/267)) ([2ebb6c8](https://github.com/dvsa/vol-app/commit/2ebb6c81e097b099598331cc85d4ffcd2830dd4f))
* **docker:** add `port_in_redirect off` for One Login redirect ([#300](https://github.com/dvsa/vol-app/issues/300)) ([9a08cf3](https://github.com/dvsa/vol-app/commit/9a08cf38029273d9e45af344a499836b0de16c42))
* **docker:** forward query parameters for GOV.UK OneLogin redirect ([#302](https://github.com/dvsa/vol-app/issues/302)) ([d1eb15f](https://github.com/dvsa/vol-app/commit/d1eb15fb7fed9ba4d9989c32b3b5dc286cd0a267))
* ecs environments defer to parameter assets_url for asset path ([#318](https://github.com/dvsa/vol-app/issues/318)) ([53da7aa](https://github.com/dvsa/vol-app/commit/53da7aad070646379dbb28636bfc704788230604))
* externalise app log level ([#265](https://github.com/dvsa/vol-app/issues/265)) ([42dec8b](https://github.com/dvsa/vol-app/commit/42dec8b6114c8de43b63ca54fca2e199d46cfe5c))
* extra-hosts entry for non Docker Desktop systems ([#256](https://github.com/dvsa/vol-app/issues/256)) ([4f126e7](https://github.com/dvsa/vol-app/commit/4f126e703132368d2fb415a7ca3dbc5e4b78f92e))
* fix for radio button alignment at smaller widths when hint is pr… ([#277](https://github.com/dvsa/vol-app/issues/277)) ([51b0f09](https://github.com/dvsa/vol-app/commit/51b0f09238c7ba304ff5f8acc1814647fbd91f17))
* fix local setup ([#254](https://github.com/dvsa/vol-app/issues/254)) ([1fb834c](https://github.com/dvsa/vol-app/commit/1fb834ce5d6dfb7c81fd945e8b6ef8637b03d72f))
* fix validation on two Reg For Operator form fields ([#307](https://github.com/dvsa/vol-app/issues/307)) ([b003847](https://github.com/dvsa/vol-app/commit/b003847c2f9f03ddb0a2d759b2eccbc4bafffb83))
* IDE removed an "unused" use statement. Adding back in as its actually essential. ([#320](https://github.com/dvsa/vol-app/issues/320)) ([f2fda0c](https://github.com/dvsa/vol-app/commit/f2fda0ce017e14752251ce9feaec2b9ee7a29a6d))
* internal modal/alert button group position and modal bottom spacing ([#305](https://github.com/dvsa/vol-app/issues/305)) ([47596ce](https://github.com/dvsa/vol-app/commit/47596ce5c6d5e80136aa3f8cb5bbdc8924d11dcf))
* **internal:** remove unnecessary login hop ([#299](https://github.com/dvsa/vol-app/issues/299)) ([6b844f1](https://github.com/dvsa/vol-app/commit/6b844f144aecde68634f5eda8451e1068d6c19a3))
* local.php.dist - api_service_mappings require full URLs ([#309](https://github.com/dvsa/vol-app/issues/309)) ([7e0ad37](https://github.com/dvsa/vol-app/commit/7e0ad37d4991a14fe1bdb536db9b2c1d3a268d13))
* refactor cascadeForm for JQ3 ([#240](https://github.com/dvsa/vol-app/issues/240)) ([fc34c80](https://github.com/dvsa/vol-app/commit/fc34c80702e1abb4b1dfe32f5edf76394e4c7e07))
* remove `laminas-form` workaround ([#268](https://github.com/dvsa/vol-app/issues/268)) ([64c5c3c](https://github.com/dvsa/vol-app/commit/64c5c3cafa2fef61acf76764152c1807e42c9fd5))
* remove display hardcoded style when unhiding elements using cascadeForm ([#311](https://github.com/dvsa/vol-app/issues/311)) ([76ee133](https://github.com/dvsa/vol-app/commit/76ee1339d9cc7f3db4041f0996a8439728faba95))
* restore "No (Operator to post)" radio for internal caseworker form. ([#338](https://github.com/dvsa/vol-app/issues/338)) ([bdd53bf](https://github.com/dvsa/vol-app/commit/bdd53bfb9b3984946b933cec27e73b03364cfc98))
* reversed lint changes to cacadeForm ([#312](https://github.com/dvsa/vol-app/issues/312)) ([ac10eda](https://github.com/dvsa/vol-app/commit/ac10eda78cc023c626084d9bb45ee19c499e1dbc))
* set filter button priority to be rendered below select filters ([#339](https://github.com/dvsa/vol-app/issues/339)) ([6b62805](https://github.com/dvsa/vol-app/commit/6b62805831bbc1bb6d6b5390a45e08dd2e485405))
* **terraform:** remove `latest` tag from variables ([#260](https://github.com/dvsa/vol-app/issues/260)) ([4ac8a30](https://github.com/dvsa/vol-app/commit/4ac8a301a565114f253225ffb911d5cd2bcd6c96))
* **terraform:** use `legacy_environment` for environment name ([#287](https://github.com/dvsa/vol-app/issues/287)) ([9f316af](https://github.com/dvsa/vol-app/commit/9f316af167a6d4453101072c9dcf631df700c928))
* variation status tag capital letter fix vol 5714 (dvsa/olcs-selfserve[#178](https://github.com/dvsa/vol-app/issues/178)) ([c02b7f8](https://github.com/dvsa/vol-app/commit/c02b7f87d25f23966edb6063f72cc20737f7f330))
