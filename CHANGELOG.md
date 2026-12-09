# Changelog

Todas as mudanças notáveis neste projeto são documentadas aqui.

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
e este projeto adere ao [Versionamento Semântico](https://semver.org/lang/pt-BR/).

---

## [Unreleased]

## [v3.0.2] - 2026-12-09

Mesmo código da tag `v3.0.1` do GitHub. No Packagist, a v3.0.1 ficou registrada com o código da 3.0.0, porque a tag foi
recriada depois da publicação, e não pode ser corrigida. Use a 3.0.2.

## [v3.0.1] - 2026-12-09

A 3.0.0 enviava o layout novo ao endpoint de produção que continua só com o layout da NT 004 (rejeição E1235) e com
`versao` 1.01, que o XSD v1.02 não admite. Esta versão adota o endpoint v2 e os esquemas v1.02 de 08/12/2026
(`esquemas-xsd-v1.02-20261208`). A produção passa a ter dois endpoints em paralelo: o anterior segue com o layout da NT
004, atendido pela linha 2.x, e o v2 recebe só o layout 1.02, atendido pela 3.x.

### Corrigido
- Produção: URL `https://sefin.nfse.gov.br/v2`. A produção restrita continua no mesmo endereço.
- DPS e pedido de evento com `versao="1.02"`. `VersaoSchema` passa a ter só `V1_02`, e os XSDs v1.00 e v1.01 saem de
  `storage/schemes`.
- `gDesconto` dos condomínios na ordem do XSD: `tpDesconto`, `xTpDesconto`, `vDesconto` (NT 009 v1.02, item 2.19).
- `ChaveAcesso` segue o `TSChaveNFSe`: letras só maiúsculas (A-Z) na inscrição federal e no código aleatório; a chave
  informada é posta em maiúsculas.
- `emitRepres` da NFS-e: o campo do XSD é `indRepresentacao`, e o `NfseXmlParser` devolve essa chave (antes lia
  `indRepres`, que não existe, e o valor vinha sempre nulo).
- `gAjusteBCLocImoveis` aceita no máximo 10 ocorrências por unidade imobiliária (era 1000).
- `idEvManifRej` e `idBloqOfic` seguem o `TSIdNumEvento`: chave de acesso seguida do tipo do evento (56 posições).

## [v3.0.0] - 2026-12-07

Versão estável da 3.0.0. **BREAKING.** Adequação às releases 1, 2 e 3 da NT 009 (v1.01 e itens 2.17 e 2.18 da v1.02), com os
esquemas de produção restrita de 24/11/2026. Reúne os pré-lançamentos rc.1 a rc.3. O XML do layout novo não é compatível
com o leiaute da NT 004 usado pela linha 2.x; para migrar, veja a seção Migração do rc.1.

## [v3.0.0-rc.3] - 2026-12-04

Terceiro pré-lançamento da 3.0.0: adequação aos itens 2.17 e 2.18 da NT 009 v1.02.

### Adicionado
- Leitura do grupo `emitRepres` da NFS-e (NT 009 v1.02, item 2.18): o `NfseXmlParser` devolve `emitRepres` com `indRepres` e
  o CNPJ ou o CPF do representante que emitiu em nome do contribuinte; `null` quando a nota não foi emitida por representação.

### Alterado
- Chave de acesso no formato da NT 009 v1.02 (item 2.17): série da DPS e código aleatório alfanumérico de 4 posições no
  lugar do código de 9 dígitos. `ChaveAcesso` aceita letras nas posições 46 a 49, e a chave no formato anterior continua
  válida. As mensagens de validação e a máscara de chaves nos logs seguem o formato novo.

## [v3.0.0-rc.2] - 2026-12-01

Segundo pré-lançamento da 3.0.0: traz a tabela de `cIndOp` e os condomínios (release 3 da NT 009 v1.01) e corrige regras do
rc.1.

### Adicionado
- Tabela oficial de `cIndOp` (Anexo VII v1.03.00 da NT 009, `storage/cIndOp.json`) com o `IndicadorOperacaoRepository`. O
  `DpsValidator` recusa o `cIndOp` que não consta da tabela ou que não vale em NFS-e, antes do envio.
- Grupo `condominios` (NT 009 v1.01, item 2.15, subitem 99.05): `IbsCbsRequest::$condominios` com cobranças, detalhamentos e
  descontos. O validador confere a estrutura e os domínios do XSD, a correlação entre `tpCobranca` e `tpDetCobranca`, as
  descrições condicionais, `vServ` igual à soma dos `vCobranca` e `vDescIncond` e `vDescCond` iguais às somas dos descontos
  de cada tipo, e exige o grupo `imovel`.

### Alterado
- Com a NFS-e já autorizada pela SEFIN, a conferência da resposta (IBS/CBS e leitura do XML) não lança mais exceção: as
  diferenças vêm em `NfseResponse::$divergencias`, junto com a chave e o XML da nota. Antes, uma divergência, a falta do grupo
  `IBSCBS` ou um XML ilegível lançava `ServiceException` e escondia uma NFS-e emitida. `IbscbsResponseValidator::divergencias()`
  devolve a lista; `validate()` continua lançando.

### Corrigido
- Validação de resposta do IBS/CBS: o código de "vDifCBS não deve ser informado" é E1570 (era E1579) e saiu a checagem
  "vDifMun deve ser informado", que o Anexo I não traz.

## [v3.0.0-rc.1] - 2026-11-30

**Pré-lançamento da 3.0.0. BREAKING.** Adequação à NT 009 v1.01 (releases 1 e 2), esquemas de produção restrita de
24/11/2026 (`esquemas-xsd-producao-restrita-20261124`). O XML novo **não é compatível com o leiaute de produção atual
(NT 004)**, nem o antigo com o novo. O cronograma do gov.br prevê a produção em 07/12/2026, sujeito a alteração: quem emite
em produção deve permanecer na linha 2.x até a virada. O Composer não instala este pré-lançamento por padrão; para testar
na produção restrita, use `composer require marcelabeh/emissor-nfse-nacional:^3.0@RC`. Faltam a tabela de `cIndOp` e os
condomínios (release 3), previstos para a `3.0.0`.

### Alterado
- Leiaute da DPS: `finNFSe` obrigatório em `infDPS` (`DpsRequest::$finNFSe`, padrão `"0"`); `CST` e `cClassTrib` sobem para
  `valores/trib`; o grupo `gIBSCBS` é omitido nos CSTs com `ind_gIBSCBS` igual a 0 (`IbsCbsRequest::$informarGIBSCBS` força
  ou suprime); `cIndOp` opcional; série de 1 a 89999.
- Resposta da NFS-e: `vCalcDR` vira `vCalcAjusteBCISSQN`, `vCalcReeRepRes` vira `vCalcAjusteBCIBSCBS` e entra
  `vCalcAjusteBCLocImoveis`. O `IbscbsResponseValidator` aplica as RNs novas.
- CNPJ alfanumérico em `Cnpj`, `ChaveAcesso`, `Dps::gerarIdDps()` e nos validadores. O `Id` da DPS vem do `DpsIdService`.
- `indDest` e `dest` saem de `IbsCbsRequest` e vão para `DpsRequest`. O `indDest` é obrigatório em toda DPS, sem valor
  padrão (E0908 e E0910).
- `comExt`: sai `valorServicoMoeda`; entram `numeroFatura`, `valorFatura` e `numeroContratoCambio`; `nDI` e `nRE` viram
  `numeroDeclaracaoUnicaImportacao` (15 posições) e `numeroDeclaracaoUnicaExportacao` (14). Em `ModoPrestacao`, os valores
  3 e 4 mudaram de significado (3 é movimento temporário de pessoas físicas, 4 é consumo no exterior) e entrou o 5.
- Tabela `cClassTrib` atualizada para o IT 2025.002 v1.71 (173 classificações): entram `000006`, `200055` e `200056`;
  `410028` e `410034` deixam de valer em NFS-e. Os CSTs com `ind_gIBSCBS` igual a 0 são 400, 410, 620, 800, 810, 811 e 820,
  não só os três que a NT cita.

### Adicionado
- `vAjusteBC` (`ServicoRequest::$documentosAjusteBc`, enum `TipoAjusteBC`), operações com imóveis (`IbsCbsImovelRequest`
  reestruturado) e `IbsCbsRequest::$bensMoveis`.
- Código da RN oficial nas mensagens de validação.
- `ServicoRequest::$valorAjusteBcIbsCbsComExt` (`vAjusteBCIBSCBSComExt`, E0500 e E0501), `AtvEventoRequest::$codigoMunicipio`
  (`cMun` do evento, E0393 e E0394) e `verCalcIBSCBS` na NFS-e lida.
- Validações locais da release 2: `atvEvento` obrigatório no item 12 e no subitem 17.10 e proibido nos demais, salvo
  99.01.01 (E0390 e E0392); `nDUIMP` e `nDUE` conforme `movTempBens` (E0352, E0354 e E0356); grupo `imovel` conforme o
  `cIndOp` (E0928 e E0932); `cIndOp` restrito em águas marítimas (E0915).
- Emissão pelo tomador ou pelo intermediário (importação de serviço, `tipoEmissao` 2 e 3), provada na produção restrita.
  `PrestadorRequest` aceita NIF e endereço no exterior (`codigoPais`, `codigoPostalExterior`, `nomeCidadeExterior`,
  `estadoProvinciaExterior`) e `codigoMunicipio` opcional; `TomadorRequest` e `IntermediarioRequest` aceitam `razaoSocial`
  nulo, porque o emitente não informa nome nem endereço. Regras E0029, E0031, E0086, E0109, E0112, E0114, E0122, E0124,
  E0129, E0142, E0179, E0222, E0224, E0225, E0236, E0280, E0284, E0291, E0295, E0320, E0331, E0531, E0650 e E0652.

### Corrigido
- O `Id` da DPS e a conferência da chave substituída (E0042) usam a inscrição federal do emitente (prestador, tomador ou
  intermediário), e não sempre a do prestador.
- `vAjusteBC`: os tipos 101, 103, 104 e 199 exigem documento fiscal, não `docOutro` (E0479), e `docFiscalOutro` só vale
  para documentos anteriores a 2026 (E0476).

### Removido
- `ServicoRequest::$valorRecebido` (`vReceb`), que a SEFIN recusa em qualquer emissão (E0424), e `DpsRequest::$chNFSeRej`,
  que a E0034 proíbe.
- `DocDedRed`, `IbsCbsReeRepRes`, `IbsCbsDocumentoReeRepRes` e `TipoReembolsoRepasseRessarcimento`, com os DTOs de request:
  substituídos por `vAjusteBC`. Os tipos de ajuste 1, 3 e 4 foram extintos pela NT.
- `Dps::gerarChaveAcesso()` e `getChaveAcesso()` (use `gerarIdDps()` e `getIdDps()`) e `Presentation\Factory\DpsFactory`,
  descontinuada na v2.3.2.
- `storage/prefeituras.json` e o parâmetro `prefeitura`: toda emissão passa pela SEFIN Nacional.
- `consultarDpsPorChave()` (use `consultarChavePorDps()`) e os campos `nSeqEvento`, `ambGer`, `dhProc`, `nDFSe` e
  `chSubstituta` do `EventoRequest`, todos descontinuados na 2.4.0.

### Migração
- Troque `documentosDeducao` e `reeRepRes` por `documentosAjusteBc`, sem mapeamento automático (exige `vTotDoc`,
  `vAjusteAplic` e um comprobatório: `dFeNacional`, `docFiscalOutro` ou `docOutro`).
- Mova `finNFSe`, `indDest` e `dest` de `IbsCbsRequest` para `DpsRequest`.
- Em `comExterior`, troque os campos renomeados e revise os valores 3 e 4 de `modoPrestacao`. Informe `nDUIMP` quando
  `movTempBens` for 2 e `nDUE` quando for 3; com `movTempBens` 1, nenhum dos dois.
- Retire `valorRecebido` e `chNFSeRej`. O prestador emitente (`tipoEmissao` 1) só se identifica por CNPJ ou CPF (E0112 e
  E0114); a importação de serviço usa `tipoEmissao` 2 ou 3 com `cMotivoEmisTI` 1.
- Informe `atvEvento` nos serviços do item 12 e do subitem 17.10 e retire-o dos demais (exceto 99.01.01).
- Reescreva `imovel`: `cMun` é obrigatório; `inscImobFisc`, `cCIB` e o endereço passam para cada unidade.
- CNPJ alfanumérico no request: maiúsculas e sem máscara.
- Tire `prefeitura` da configuração e o município de `ConfigFactory` (`createDefault('3550308', 2)` vira `createDefault(2)`).
- Tire `nSeqEvento`, `ambGer`, `dhProc`, `nDFSe` e `chSubstituta` do `EventoRequest`.
- `consultarEventos()` passa a exigir tipo e sequencial, devolve a lista de itens da SEFIN e lança `ServiceException`
  em vez de `['erro' => ...]`.

---

## [v2.4.0] - 2026-11-24

### Adicionado
- `NfseResponse::$alertas`: avisos (`alertas[]`) previstos no contrato da API da SEFIN para a NFS-e autorizada. Antes eram
  descartados.
- Leitura do evento processado (`evento_v1.01.xsd`): `EventoResponse::$evento` e `consultarEventosProcessados()` devolvem
  data e hora do registro, sequencial e o XML assinado do evento, como comprovante. A resposta do cancelamento o traz em
  base64 simples e a consulta em base64 duplo; os dois são aceitos.
- `consultarChavePorDps()`: descobre a chave da NFS-e pelo Id da DPS.

### Corrigido
- `vDescCond` zerado: com só desconto incondicionado, a DPS saía com `<vDescCond>0.00</vDescCond>` e a SEFIN rejeitava (E0432).
- Consulta de NFS-e: `consultarPorChave()` agora preenche `chaveAcesso` e `numero` e devolve o erro real da SEFIN (antes
  qualquer falha virava "NFSe não encontrada"). O cancelamento não aparece na consulta da nota (`cStat` segue 100): use
  `consultarEventosProcessados()`.
- Substituição: a SEFIN recusa o pedido de evento `105102` enviado pelo emitente (E1861). O `EventoValidator` passa a
  recusá-lo e orientar a emitir a DPS substituta com `subst`, que faz a SEFIN registrar o evento na nota original.
- Substituição: o `DpsValidator` aplica a RN E0042 (parte 2): o município, o tipo de inscrição e a inscrição da chave
  substituída devem ser os do prestador da DPS. O dígito verificador da chave não é validado, porque o cálculo não
  consta nos documentos oficiais; a SEFIN o confere.

### Descontinuado
Só marcados como `@deprecated`: continuam funcionando como antes.
- `consultarDpsPorChave()`: nunca funcionou (a SEFIN consulta a DPS pelo Id da DPS, não pela chave da NFS-e). Use
  `consultarChavePorDps()`.
- `consultarEventos()`: a SEFIN exige tipo e sequencial (sem eles responde 405). Use `consultarEventosProcessados()`.
- `nSeqEvento`, `ambGer`, `dhProc`, `nDFSe` e `chSubstituta` do `EventoRequest`: os quatro primeiros são do evento processado
  (resposta) e sempre foram ignorados; o último pertence ao pedido de substituição, que a SEFIN recusa.

---

## [v2.3.2] - 2026-11-23

### Corrigido
- **`vServ` era enviado líquido de desconto.** Com serviço de 1000,00 e desconto incondicional de 100,00 o XML
  saía `vServ=900.00` e `vDescIncond=100.00` (desconto aplicado em dobro). Agora `vServ` é o valor bruto.
  Quem emite com desconto passa a ter valores diferentes na NFS-e: conferir em produção restrita antes de atualizar.
  `Servico::getValorServicos()` devolve o bruto; `getValorTotal()` continua sendo o líquido de descontos.
- **Limites de texto agora são medidos em caracteres, não em bytes.** Uma descrição de serviço (`xDescServ`, máx.
  2000) com acentos podia passar de 2000 bytes e ser recusada pela lib mesmo estando dentro do limite do XSD, que
  conta caracteres. Vale para todos os campos de texto validados (descrição, nome, endereço, complemento etc.).
- **Prestador CPF voltou a conseguir emitir.** `Dps::gerarChaveAcesso()` lançava `InvalidChaveAcessoException`
  para CPF (chave de 47 posições). A inscrição federal agora ocupa as 14 posições do `TSIdDPS` (CPF com zeros à
  esquerda), como já fazia o `DpsIdService`.
- **`NfseResponse::chaveAcesso` deixou de devolver uma chave inventada.** Sem o XML da resposta ele é `null`;
  antes caía numa "chave" montada a partir da DPS, que não é chave de NFS-e.
- **Base de cálculo local do ISSQN** passou a subtrair o desconto incondicional
  (`vBC = vServ - vDescIncond - deduções - benefício municipal`). Valor informativo, não enviado.
- **Logs:** o `SensitiveDataSanitizer` passou a mascarar CNPJ e chave de acesso alfanuméricos (CNPJ alfanumérico a
  partir de julho de 2026).
- **`examples/MakeDps.php`** era rejeitado pela própria validação da lib nos três requests (sem `totTribTipo` e
  NBS, tomador no exterior sem `cNaoNIF`, país fora do ISO-2, NBS, processo e benefício com tamanho errado).

---

## [v2.3.1] - 2026-07-02

### Corrigido
- **Certificado próximo do vencimento não bloqueia mais a emissão.** A construção
  do cliente lançava `CertificateExpiringException` quando o certificado vencia em 30 dias ou menos. Agora só o certificado **efetivamente vencido** bloqueia
  (`CertificateExpiredException`).

### Descontinuado
- `CertificateExpiringException` — não é mais lançada e está `@deprecated`;
  será removida numa versão major futura. Monitorar a janela de renovação cabe ao
  integrador, via `getCertificate()->getValidTo()`.

---

## [v2.3.0] - 2026-06-15

### Fixed
- Benefício municipal (`vRedBCBM`/`pRedBCBM`) agora reduz a `baseCalculo` do ISSQN (XSD: `vBC = vServ - descIncond - deduções - BM`). Antes era ignorado no cálculo, inflando o ISS quando `aliquotaIss != null`.
- `totTrib`: removida a presunção de valores. O builder não preenche mais `vTotTrib` com `0.00`/ISS quando o cliente nada informa; campo obrigatório ausente lança exceção.
- `comExterior`: removidos os defaults presumidos (`mdPrestacao`/`tpMoeda`/`mecAFComexP` etc.) na conversão DTO→entidade — campo obrigatório ausente lança exceção em vez de inventar valor.
- `atvEvento`: removidos os defaults presumidos (`xNome=''`, datas=`now`, endExt vazio) — campos obrigatórios vêm do cliente ou geram erro.
- `docDedRed` (DTO→entidade): removidos os defaults presumidos (`tipoDocumento='nDoc'`, `tpDedRed='99'`, data=`now`, valores=`0.00`) — campos obrigatórios vêm do cliente ou geram erro.
- `xNome` de destinatário (`IbsCbsDest`) e fornecedor (`IbsCbsFornecedor`) é rejeitado se vazio na construção da entidade (obrigatório no XSD), em vez de aceitar string vazia presumida.
- Builder `piscofins`: deixa de emitir o grupo sem `CST` (obrigatório, `TCTribOutrosPisCofins`); lança exceção em vez de gerar XML inválido.

### Added
- Validação: benefício municipal (`vRedBCBM`) não pode exceder `vServ` (evita base de cálculo negativa).
- Validação: `totTrib` é obrigatório (`TCTribTotal`) e, no modo `vTotTrib`, exige `vTotTribFed`/`vTotTribEst`/`vTotTribMun`.
- Validação: `comExterior` exige `mecAFComexP`/`mecAFComexT`/`movTempBens`/`mdic` (todos `minOccurs=1` no XSD).
- Validação: `docRef` é obrigatório quando a NFS-e é emitida pelo Tomador ou Intermediário (`tpEmit=2`/`3`), conforme documentação do XSD.

---

## [v2.2.9] - 2026-06-15

### ⚠️ BREAKING CHANGES
- Removido `valorDeducoes` de `ServicoRequest`/`Servico`. Migração: use `valorDeducaoPadrao` (`<vDR>`).

### Fixed
- Dedução via `<vDedRed>` (`pDR`/`vDR`/`documentos`) agora reduz `baseCalculo` e `valorIss`. Antes só `valorDeducoes` calculava, inflando o ISS com `aliquotaIss != null`.

### Added
- Validação: dedução e soma de descontos não podem exceder `vServ`.
- Validação: campos obrigatórios, decimal `TSDec15V2` e `vDeducaoReducao ≤ vDedutivelRedutivel` em `docDedRed`.
- `CstClassTribRepository::findValidosParaNfse()`.

---

## [v2.2.8] - 2026-06-12

Falsos positivos do validador IBS/CBS que rejeitavam NFS-e válidas (aceitas pela SEFIN com `cStat=100`).

### Fixed
- Campos escalares da resposta voltam `0.00` por padrão da SEFIN: `vCalcReeRepRes` (E1531/E1533), `pRedutor` (E1522/E1523), `pRedAliq*` (E1541/E1546/E1551) e `vDif*` (E1566/E1570/E1580) passam a considerar "informado" só quando `> 0`
- `hasReducaoIBS()/hasReducaoCBS()`: `pRedIBS/pRedCBS = 0.0` (97 dos 156 códigos) era lido como "possui redução", exigindo `pRedAliq*` que a SEFIN não envia. Agora redução só existe com percentual `> 0`
- Destinatário no exterior (`indDest=1`) escapava à validação de endereço; agora valida o ramo `endExt` do `TCEndereco` (`cPais`/`cEndPost`/`xCidade`/`xEstProvReg`) e rejeita nacional+exterior simultâneos

### Changed
- `gDif` com `pDifUF=pDifMun=pDifCBS=0` agora é rejeitado (grupo vazio deve ser omitido)

---

## [v2.2.7] - 2026-06-11

Ajustes de leiaute confirmados pela **NT-007 SE/CGNFS-e v1.0**.

### Added
- `TribFederalRequest`/`TribFederal`: campos `vBCPisCofins`, `vPis` e `vCofins` (débito próprio de PIS/COFINS; retenções seguem em `vRetCSLL`)
- `ServicoRequest`: campos `vTotTribFed`, `vTotTribEst` e `vTotTribMun` (totais aproximados, Lei 12.741/2012)
- Validação do domínio oficial do `CST` de PIS/COFINS (`TSTipoCST`)

### Fixed
- `vTotTrib`: builder ignorava os totais informados e emitia `0.00`; agora usa os valores de `ServicoRequest`
- Endereço de tomador/intermediário: `xLgr`/`nro`/`xBairro` exigidos quando há endereço, evitando tags vazias rejeitadas pelo XSD

### Changed
- Endereço de tomador e intermediário agora opcional (`TCInfoPessoa/end` é `minOccurs=0`): `?Endereco` nas entidades e `?string` nos Requests. Retrocompatível; omite `<end>` quando ausente. Permite consumidor final (CPF) sem endereço

---

## [v2.2.6] - 2026-06-11

### Added
- `NfseResponse::erros` e `EventoResponse::erros`: lista completa dos erros da SEFIN (`[{codigo, descricao}, ...]`), já que ela pode retornar mais de um por vez; `mensagem` segue com o primeiro
- Logger **PSR-3** injetável via `NfseNacionalFacade::create()` e `ServiceFactory` (`Psr\Log\LoggerInterface` opcional, padrão `Psr\Log\NullLogger`) — aceita Monolog/Symfony/etc. Inclui `SanitizedLogger` (PSR-3) que mascara CPF/CNPJ/chave/e-mail antes de escrever

### Fixed
- `xItemPed`: limite corrigido de 255 para 60 caracteres (`TSNumeroEndereco`) e validação do teto de 99 itens (`maxOccurs`)
- Endereço de obra e de evento: `xs:choice` CEP|endExt passa a ser exigida e o endereço no exterior é validado

### Removed (breaking)
- `NfseResponse::codigoVerificacao`, `ServicoRequest::codigoCnae` e `TomadorRequest::nomeFantasia`: campos sem correspondência no XSD desta API

---

## [v2.2.5] - 2026-06-11

### Fixed
- `NfseXmlParser::parse()` exigia um envelope `<CompNFSe>` que a Sefin Nacional não usa em nenhuma resposta, retornando vazio para o XML real; com isso a v2.2.4 não populava `chaveAcesso`/`numero` e caía no fallback (chave do DPS, número nulo). Agora ancora em `<NFSe>` — a raiz real da emissão e da consulta (`SefinNacional_1.6.0`), conforme o XSD oficial (`TCNFSe`)

### Removed
- Dependência do envelope `<CompNFSe>` (leiaute ABRASF municipal), inexistente nas respostas desta API e ausente do XSD oficial

---

## [v2.2.4] - 2026-06-11

### Fixed
- Erro de cancelamento e demais eventos retornava sempre `"Erro ao cancelar NFSe"` genérico; agora extrai `Codigo`+`Descricao` de `erro[]` da SEFIN (`SefinNacional_1.6.0`), igual à emissão. O payload cru segue em `dados`
- Emissão bem-sucedida retornava a chave gerada localmente (do DPS) e não preenchia o número; agora `chaveAcesso` e `numero` vêm da NFS-e autorizada na resposta da SEFIN (atributo `Id` e `nNFSe`)

---

## [v2.2.3] - 2026-06-10

### Fixed
- Erro de emissão retornava sempre `"Erro ao emitir DPS"` genérico; agora extrai `Codigo`+`Descricao` de `erros[]` da SEFIN (`SefinNacional_1.6.0`). O payload cru segue em `dados`

---

## [v2.2.2] - 2026-06-10

### Fixed
- **BUG-06** — prestador-emitente: `xNome` e `<end>` do prestador são `minOccurs=0` no XSD e proibidos quando `tpEmit=1` (`E0121`/`E0128`); agora omitidos nesse caso
- `gReeRepRes/documentos/fornec`: grupo do fornecedor não era validado (choice, `xNome`, `cNaoNIF`)
- Tetos de cardinalidade XSD não validados: `documentos` e `docDedRed` (1000), `refNFSe` (99)
- `dest`: endereço sem CEP/número fabricava `<CEP>00000000</CEP>`/`<nro>` vazio; agora exige campos do `endNac`
- `dest/end/endExt` e `imovel/end/endExt`: endereço no exterior inalcançável/não validado
- `cCIB`: exigia 8 dígitos; `TSCodCIB` aceita 8 alfanuméricos
- `Nif` (VO): limite 20 → 40 caracteres (`TSNIF`)
- Eventos: `xMotivo` exigido nas rejeições quando `cMotivo=9` (AnexoIV E1944/E1949/E1954)
- Schema: pattern do `serie` mantido sem âncoras `^`/`$` (literais em XSD rejeitam toda série)

### Changed
- `Configuration::getVersion()` deriva a versão da tag git/Packagist (`composer-runtime-api`)

---

## [v2.2.1] - 2026-06-10

### Fixed
- Certificado coletado prematuramente pelo GC: o `ServiceFactory` (única referência ao `CertificateManager`) era descartado logo após inicializar os serviços, disparando o `__destruct` que apaga os PEMs temporários. Como o cURL os relê do disco a cada request, a emissão falhava com `CURL Error 58: could not load PEM client certificate`. A posse do `CertificateManager` foi movida para o `CurlHttpClient` — único consumidor dos PEMs —, eliminando a dependência da ordem de coleta de lixo

### Changed
- `CurlHttpClient` passa a receber `CertificateManagerInterface` (em vez de `certPath`/`privateKeyPath`) e materializa os PEMs sob demanda na primeira request, memoizando os caminhos. Nenhum segredo é escrito em disco se nenhuma request for feita

### Added
- Teste de regressão `CertificateLifetimeTest`: garante que os PEMs persistem enquanto o cliente HTTP vive e são removidos quando ele é destruído

---

## [v2.2.0] - 2026-06-09

### Fixed
- IBS/CBS: validação de regras de negócio (`cClassTrib`, `gDif`, `gTribRegular`) estava inativa em produção — `ServiceFactory` não injetava o `CstClassTribRepository` no `DpsValidator`
- IBS/CBS: diferimento parcial por esfera (`pDif=0`) gerava falso positivo (`E1570`/`E1580`) e bloqueava NFS-e válida
- IBS/CBS: resposta da SEFIN sem o grupo `IBSCBS` (quando a DPS o enviou) era ignorada silenciosamente; agora lança `ServiceException`
- IBS/CBS: `cNaoNIF` do destinatário podia violar o `xs:choice` (emitido fora do `if/elseif`)
- `verificarDpsExiste()` e `emitirPorDecisaoJudicial()` quebravam em runtime — operações `verificar_dps` e `decisao_judicial_nfse` ausentes da configuração
- `Tomador` por `cNaoNIF`/`CAEPF` era descartado no mapeamento DTO→entidade
- Endereço exterior de tomador/intermediário gerava `endExt` com campos vazios (validador exigia campos nacionais)
- `pRedBCBM` formatado com 3 casas decimais era rejeitado pelo XSD (`TSDec3V2` = 2 casas)
- Ranges decimais alinhados aos tipos XSD (`pAliq`, `pAliqPis/Cofins`, `pTotTrib*`)
- `tpAmb` como string `'2'` passava na validação e quebrava com `TypeError`
- Eventos: `xMotivo` obrigatório por tipo (alinhado ao `minOccurs` do XSD), código "Outros" por tipo (9 cancelamento, 99 substituição), e campos dos eventos de ofício/bloqueio (`xProcAdm`, `idEvManifRej`, `codEvento`, `idBloqOfic`)
- Segurança: `XsdValidator` sem `LIBXML_NOENT`; `CertificateManager` remove arquivos temporários no destrutor; `CurlHttpClient` sem `Content-Type` duplicado

### Changed
- **BREAKING** — `EventoRequest::tipoAmbiente` e `Evento::getTipoAmbiente()`: `string` → `int` (padronizado com `DpsRequest`)
- `NfseNacionalFacade::create()` aceita `Configuration|array`

### Removed
- `DpsIdService::generatePrefixedEvento()` — formato de `Id` antigo (com `nPedRegEvento`, removido pelo governo em 27/12/2025)

### Added
- Testes `ApiEndpointsTest` e `CClassTribTabelaIntegridadeTest`

---

## [v2.1.1] - 2026-05-22

### Added
- `SensitiveDataSanitizer` — sanitiza CPF, CNPJ, e-mail, chaves de acesso (50 dígitos) e campos sensíveis (`senha`, `token`, `password`, etc.) antes de logar; implementado em `src/Infrastructure/Security/`
- `LoggerInterface` — contrato mínimo (`info`, `warning`, `error`) para injeção nos services
- `NullLogger` — implementação padrão (sem output); evita dependência de pacotes externos
- `SanitizedLogger` — implementação opcional com sanitização automática via `SensitiveDataSanitizer`; aceita qualquer `Closure` como writer (arquivo, PSR-3 externo, etc.)
- `roave/security-advisories` adicionado em `require-dev` — bloqueia instalação de dependências com CVEs conhecidos

### Changed
- `EmitirDpsService`, `ConsultarNfseService`, `CancelarNfseService`: aceitam `LoggerInterface` como dependência opcional (padrão `NullLogger`) — erros de HTTP e validação são logados via interface
- `NfseNacionalFacade`: todos os métodos públicos documentados com `@throws` explícitos (`ValidationException`, `ServiceException`, `CertificateExpiredException`, `CertificateExpiringException`)
- `EmitirDpsService`: `\RuntimeException` em `compactarXml` e `descompactarXml` convertidos para `ServiceException` — exceções tipadas em toda a pilha
- `composer.json`: adicionados `type: library`, `support` (issues + source), keywords expandidos (sefin, ibs, cbs, nota-fiscal-servico, fiscal, brasil), `role: Maintainer` no autor principal

---

## [v2.1.0] - 2026-05-22

### Changed
- `NfseXmlParser`: parser expandido para extrair todos os campos da NFS-e conforme XSDs v1.01 — identificação (`ambGer`, `cStat`, `dhProc`, `xLocEmi`, `xLocPrestacao`, `xTribNac`, `xTribMun`, `xNBS`, `xOutInf`), emitente (`emit`), valores da NFS-e, DPS embutida completa (`TCInfDPS`: `verAplic`, `cMotivoEmisTI`, `chNFSeRej`, `cLocEmi`; `TCInfoPrestador`/`TCInfoPessoa`: `cNaoNIF`, `CAEPF`; `TCCServ`: `cIntContrib`; `TCComExterior`; `TCAtvEvento`: `xNome`, `dtIni`, `dtFim`; `TCInfoObra`: `cCIB`; `TCSubstituicao`: `cMotivo`, `xMotivo`; `TCVServPrest`: `vReceb`; `TCInfoDedRed` como bloco choice `pDR|vDR`; `TCTotTrib` como choice `vTotTrib|pTotTrib|indTotTrib`; `TCTribOutrosPisCofins`: `CST`, `vBCPisCofins`, `pAliqPis`, `pAliqCofins`; `TCTribMunicipal`: `pAliq`) e bloco IBS/CBS (`TCRTCIBSCBS`: `cLocalidadeIncid`, `xLocalidadeIncid`, `pRedutor`, `valores`, `totCIBS`)

### Fixed
- `DpsXmlBuilder`: `pAliq` agora formatado com `number_format(..., 2)` antes de serializar — `TSDec1V2` exige exatamente 2 casas decimais e o cast de float nativo não garante isso; campo omitido quando `null` (era sempre emitido)
- `DpsXmlBuilder`: ordem de `cPaisResult` e `tpImunidade` em `<tribMun>` corrigida para respeitar a sequência do XSD `TCTribMunicipal` (`cPaisResult` vem antes de `tpImunidade`)
- `DpsXmlBuilder`: `<BM>` agora emite `vRedBCBM` **ou** `pRedBCBM` (if/elseif) — eram dois `if` independentes, violando o `xs:choice` de `TCBeneficioMunicipal`
- `DpsXmlBuilder`: `buildExigSusp` removido fallback `?? ''` em `nProcesso` e `?? '1'` em `tpSusp` — string vazia viola o pattern `[0-9]{30}` de `TSNumProcExigSuspensa`; a entidade já garante os valores
- `DpsValidator`: validação de `inscricaoMunicipal` do intermediário agora verifica comprimento mínimo de 1 caractere além do máximo de 15 — consistente com a validação do prestador e do tomador (`TSInscMun`)

### Removed
- `NfseNacionalFacade::consultarDanfse()` e `consultarDanfseNfse()` — endpoints da API do governo serão suspensos em 01/07/2026 conforme NT 008; a geração do DANFSe passa a ser responsabilidade do software consumidor a partir do XML da NFS-e retornado por `consultarPorChave()`
- `ConsultarNfseService::consultarDanfse()` e `consultarDanfseNfse()`
- `ApiEndpoints::consultarDanfse()`, `consultarDanfseNfseCertificado()` e `consultarDanfseNfseDownload()`
- Operações `consultar_danfse`, `consultar_danfse_nfse_certificado` e `consultar_danfse_nfse_download` da `Configuration`
- URLs legadas `nfse_homologacao` e `nfse_producao` do portal emissor nacional — usadas exclusivamente pelo fluxo DANFSE removido

---

## [v2.0.4] - 2026-05-22

### Security
- SHA-1 substituído por SHA-256 na assinatura XML (`XmlSigner`)
- Proteção XXE em todos os parsers XML (`DpsXmlParser`, `ErrorXmlParser`, `NfseXmlParser`) via `LIBXML_NONET | LIBXML_NOENT`
- Temporários de certificado reescritos com `tempnam()` eliminando vulnerabilidade TOCTOU; conteúdo zerado antes de `unlink`
- Expiração de certificado agora lança `CertificateExpiringException` em vez de `trigger_error`

### Added
- `CertificateExpiringException` — exceção dedicada para certificados próximos do vencimento
- `ApiConnectorInterface` — contrato para o conector HTTP
- `XsdValidatorInterface` — contrato para o validador XSD
- `Servico`: campos `percentualDeducao` (`pDR`) e `valorDeducaoPadrao` (`vDR`) conforme XSD `TCInfoDedRed xs:choice`

### Changed
- `Servico`: parâmetros `tribISSQN`/`tpRetISSQN` migrados de `string` para enums tipados (`TributacaoIssqn`, `TipoRetencaoIssqn`)
- `Servico`: validação `xs:choice` para `locPrest` — obrigatório informar `cLocPrestacao` ou `cPaisPrestacao`
- `Telefone`: validação ampliada para 6–20 dígitos conforme XSD `TSTelefone` (suporte a números internacionais)
- `EmitirDpsService`, `CancelarNfseService`, `ConsultarNfseService`: type hints migrados para interfaces (DIP)
- `XsdValidator`: suporte a múltiplas versões de schema (v1.00 e v1.01) via enum `VersaoSchema`
- `DpsXmlBuilder`: emite `<pDR>` e `<vDR>` no bloco `<vDedRed>` quando informados
- CI: matrix agora testa PHP 8.3 e 8.4; PHP-CS-Fixer bloqueia o pipeline em vez de continuar com erro
- Release workflow: extensions PHP declaradas, extrai release notes apenas da seção da tag atual

### Fixed
- `EventoValidator`: data do evento agora é validada como ISO 8601 antes de instanciar `DateTimeImmutable`, evitando `DateMalformedStringException` não capturada
- `DpsXmlBuilder`: `tribISSQN`/`tpRetISSQN` agora usam `.value` do enum corretamente

### Removed
- Dependência `tecnickcom/tcpdf` — nunca utilizada
- Dependência dev `symfony/var-dumper` — nunca utilizada
- `Helpers.php` e entrada `autoload.files` — função `now()` nunca chamada
- `DpsInterface` — interface órfã sem nenhuma implementação

---

## [v2.0.3] - 2026-05-16

### Added
- Endpoint `HEAD /dps/{id}` — verificar se NFS-e foi gerada a partir do DPS (`$facade->verificarDpsExiste()`)
- Endpoint `POST /decisao-judicial/nfse` — emitir NFS-e por decisão judicial (`$facade->emitirPorDecisaoJudicial()`)
- `HttpClientInterface`: método `head()`
- `CurlHttpClient`: implementação de HEAD request
- `ApiConnector`: método `head()`
- `ApiEndpoints`: métodos `verificarDps()` e `decisaoJudicialNfse()`
- `prefeituras.json`: operações `verificar_dps` e `decisao_judicial_nfse`

### Changed
- `ConsultarNfseService`: novo método `verificarDpsExiste()`
- `EmitirDpsService`: novo método `executarPorDecisaoJudicial()` com validação XSD NFSe v1.01

### Fixed
- Release workflow: dependências dev mantidas para execução de testes no CI

---

## [v2.0.2] - 2026-05-16

### Added
- GitHub Actions: workflow de release automático ao criar tag `v*`
- Guia de integração com ERPs (`docs/`)

### Fixed
- Release workflow: atualização para versão mais recente da action

---

## [v2.0.1] - 2026-05-15

### Added
- `DpsValidator`: validação completa de todos os campos contra XSDs oficiais v1.01
  - `tpEmit` obrigatório
  - `comExterior`: `tpMoeda` + `vServMoeda` obrigatórios quando bloco presente
  - `atvEvento`: `dtIni` + `dtFim` obrigatórios quando bloco presente
  - Tomador/Intermediário: documento + `xNome` obrigatórios quando bloco presente

### Changed
- `ServicoRequest`: campos `valorDeducoes`, `descontoIncondicionado`, `descontoCondicionado`, `aliquotaIss` agora `?float` conforme XSD
- `Servico`: aceita `Money|null` para descontos e deduções
- `EmitirDpsService` e `DpsXmlBuilder`: tratamento de nulos nos campos opcionais

---

## [v2.0.0] - 2026-05-15

### Added
- Lançamento inicial da biblioteca
- Clean Architecture com 4 camadas: Domain, Application, Infrastructure, Presentation
- 10 Value Objects: `Cnpj`, `Cpf`, `ChaveAcesso`, `CodigoMunicipio`, `Cep`, `Email`, `Telefone`, `Money`, `InscricaoMunicipal`, `Nif`
- Entidades de domínio: `Dps`, `Nfse`, `Prestador`, `Tomador`, `Intermediario`, `Servico`, `Evento`, `Endereco`
- Services: `EmitirDpsService`, `ConsultarNfseService`, `CancelarNfseService`
- Builders XML: `DpsXmlBuilder`, `EventoXmlBuilder`, `EventoEnvelopeBuilder`
- Validador XSD contra schemas oficiais v1.00 e v1.01
- Enums tipados: `TipoAmbiente`, `TributacaoIssqn`, `TipoRetencaoIssqn`, `RegimeTributario`, `VersaoSchema` e outros
- Facade `NfseNacionalFacade` para uso simplificado
- PHPStan level 8 configurado (0 erros)

[Unreleased]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v3.0.2...HEAD
[v3.0.2]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v3.0.1...v3.0.2
[v3.0.1]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v3.0.0...v3.0.1
[v3.0.0]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.4.0...v3.0.0
[v3.0.0-rc.3]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v3.0.0-rc.2...v3.0.0-rc.3
[v3.0.0-rc.2]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v3.0.0-rc.1...v3.0.0-rc.2
[v3.0.0-rc.1]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.4.0...v3.0.0-rc.1
[v2.4.0]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.3.2...v2.4.0
[v2.3.2]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.3.1...v2.3.2
[v2.3.1]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.3.0...v2.3.1
[v2.3.0]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.9...v2.3.0
[v2.2.9]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.8...v2.2.9
[v2.2.8]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.7...v2.2.8
[v2.2.7]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.6...v2.2.7
[v2.2.6]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.5...v2.2.6
[v2.2.5]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.4...v2.2.5
[v2.2.4]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.3...v2.2.4
[v2.2.3]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.2...v2.2.3
[v2.2.2]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.1...v2.2.2
[v2.2.1]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.2.0...v2.2.1
[v2.2.0]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.1.1...v2.2.0
[v2.1.1]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.1.0...v2.1.1
[v2.1.0]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.0.4...v2.1.0
[v2.0.4]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.0.3...v2.0.4
[v2.0.3]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.0.2...v2.0.3
[v2.0.2]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.0.1...v2.0.2
[v2.0.1]: https://github.com/marcelabeh/emissor-nfse-nacional/compare/v2.0.0...v2.0.1
[v2.0.0]: https://github.com/marcelabeh/emissor-nfse-nacional/releases/tag/v2.0.0
