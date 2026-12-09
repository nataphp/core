# Revisão da API da classe Form

Core 3.1.4, 2026-12-08. A classe `Nata\Form\Form` (`src/Form/Form.php`), as coleções (`BaseCollection`, `ElementCollection`), o `FormRegistry` e o componente `Form` (`src/Controller/Component/Form.php`).

**Recomendação.** Fazer em duas fases. Uma **3.2** compatível corrige o comportamento errado e marca como obsoleto o que vai sair, sem obrigar a mudar nenhuma aplicação. Uma **4.0** limpa a API e muda os dois comportamentos que hoje podem estragar dados (a entidade alterada num formulário inválido e os campos que não vêm no POST). Os testes de ida e volta (secção 6) entram antes da 3.2 e são a rede de segurança das duas fases.

## 1. Como as aplicações usam a API hoje

Medido em 11 aplicações (acertev, aobalcao, appontece, calendas, contascasa, corodeatores, elzivar, marcarte, naoperca, proescala, sergiodinislopes), cerca de 200 classes de formulário:

| Uso | Ocorrências |
|---|---|
| `$this->Form->get('Alias', ['data' => $entidade, ...])` | 159 |
| `$form->isValid()` | 150 |
| `elements()->loadAll([...])` nas classes de formulário | 141 |
| `->timestamp(` | 38 |
| `->ajax(` | 36 |
| `->isEmpty(`, `->submitted(` | 19, 9 |
| `->clear(`, `->disable(`, `->invalidate(`, `->dataManager(` | 2, 3, 1, 2 |
| `add(...)` nas classes de formulário | 0 |
| `addElement`, `addFieldset`, `addGroup`, `addButton` | 0 |
| `translate`, `duplicate`, `flattenData`, `allowFiles`, `liveValidate`, `confirmPageLeave`, `refererUrl`, `outdated`, `afterValidation`, `beforeValidation` | 0 |

O padrão é sempre o mesmo:

```php
$form = $this->Form->get('Dish/Main', ['data' => $item, 'is_new' => $item->isNew()]);
if (!$form->isValid()) {
    return;
}
// gravar $item, já alterado pelo formulário
```

O formulário lê as suas opções próprias com `$this->config('is_new')`. É um bom padrão e fica.

**Contornos que as aplicações tiveram de escrever.** Cada um corresponde a um buraco da API:

- `toArray()` reescrito (acertev, marcarte, aobalcao): um erro posto depois do `isValid()` não chegava ao JSON. O core já o corrigiu para os elementos (NATAPHP-20), por isso estes `toArray()` já podem sair, menos para o `isValid` de fieldsets e grupos.
- `showModelError()` (acertev, marcarte, calendas, aobalcao): põe um erro do modelo no campo, ou devolve-o quando o campo não existe. É o `invalidate()` que a API devia ter, com recurso para um erro do formulário inteiro.
- `stagedUpload()` (aobalcao, marcarte): obter o ficheiro de um upload depois da validação.

## 2. Inventário

Legenda: **ok** funciona como diz; **⚠** funciona com uma armadilha; **✗** errado ou sem efeito.

### Construir

| API | Estado | Nota |
|---|---|---|
| `__construct(array $config)` | ⚠ | Várias chaves só são aplicadas quando são verdadeiras: `'ajax' => false`, `'clear' => false` e `'disable' => false` não fazem nada (`:311-334`). As chaves `elements`, `fieldsets`, `groups`, `buttons` e `translate` são aceites e ignoradas. |
| `initialize()`, `startup()` | ok | Os dois correm no construtor, um a seguir ao outro. O `startup()` não tem razão de existir à parte. |
| `add($name, $elements = [], $config = [])` | ✗ | Faz três coisas: com um array cria um elemento ou um botão; com um nome e um array não vazio cria um **grupo**. `add('email', ['element' => 'email'])` cria um grupo chamado `email`. |
| `addElement`, `addFieldset`, `addGroup`, `addButton` | ⚠ | Devolvem `void`, enquanto `add()` e `elements()->load()` devolvem o objeto criado. |
| `elements()`, `fieldsets()`, `groups()`, `buttons()` | ok | É o que as aplicações usam. |
| `elements()->load(['type' => …])` | ⚠ | `type` tem prioridade sobre `element` (compatibilidade 2.x). Um `type` de `submit`, `button` ou `link` passado a `add()` cria um botão. |
| `elements()->load()` com um `element` desconhecido | ✗ | Recua para a classe base `Element` sem dizer nada e só falha no render, com «widget not found». |

### Opções do formulário

| API | Estado | Nota |
|---|---|---|
| `ajax()`, `action()`, `method()`, `disable()`, `allowFiles()`, `liveValidate()` | ⚠ | Os atributos do `<form>` são construídos de uma vez, na primeira chamada a `attributes()`, e não são atualizados depois. Numa entidade com `id` essa primeira chamada acontece já no construtor (`addClass('edit')`, `:348-350`). Por isso um `$form->ajax(false)` no controller fica sem efeito na edição e funciona na criação. `allowFiles()` e `liveValidate()` atualizam o atributo; os outros não. |
| `clear()`, `disable()` | ⚠ | No JSON, o `clear` é aplicado pelo JS mesmo quando a resposta tem erros (`submit.js`). |
| `timestamp()`, `outdated()` | ok | `outdated()` não é usado por nenhuma aplicação. |
| `confirmPageLeave()` | ✗ | O JS chama `nata.dom.confirmPageLeave`, que não existe, e rebenta à primeira alteração. |
| `translate()` | ✗ | Guarda o valor e nada o lê. |
| `allow()`, `deny()` | ✗ | `allow` guarda o valor e nada o lê; `deny` não faz nada. |
| `duplicate()` | ? | Passa ao `DataManager`. Nenhuma aplicação usa e não há testes. |
| `flattenData()` | ✗ | Os nomes dos campos continuam com o prefixo `form[...]` e o pedido é lido sem ele (`BaseCollection.php:160`). Num GET conta sempre como submetido. |
| `id()` | ✗ | Um `id` diferente do nome do formulário muda o `name` dos campos para `<id>[x]`, mas os dados continuam a ser lidos de `<form>`. |
| `theme()`, `layout()`, `columnSize()`, `labelAsPlaceholder()` | ok | Retirados na 3.0; lançam uma exceção que diz o que usar em vez deles. |

### Dados

| API | Estado | Nota |
|---|---|---|
| `data($property = null)` | ⚠ | Três funções num só método: sem argumento devolve o array, com uma string lê uma propriedade, com um array ou uma entidade substitui os dados. |
| `submittedData()` | ⚠ | Altera o `Request` (`$request->data($sub)` e `$request->data($form, null)`, `:741-744`): depois de ler o formulário, o resto do pedido deixou de ter a chave do formulário. |
| `hasEntity()`, `dataManager()` | ok | |
| Aplicação à entidade | ✗ | Os campos válidos são aplicados à entidade mesmo quando o formulário é inválido. `_csrfToken` e `___timestamp` também lá vão parar. Um campo que não vem no POST (um `disabled`, um `widget='static'`) põe a propriedade a `null`, e uma password vazia na edição grava `''`. |

### Validar

| API | Estado | Nota |
|---|---|---|
| `isValid($callback = null)` | ⚠ | O resultado fica em cache. O `$callback` nunca é chamado. Um `$_FILES` sem `allowFiles` torna o formulário inválido sem nenhuma mensagem. |
| `afterValidation($event, $valid)` | ✗ | O resultado final é `$event->data('valid')`. Um `invalidate()` lá dentro mostra o erro, mas o `isValid()` devolve `true` e o controller grava. |
| `invalidate($field, $message)` | ⚠ | Só procura os elementos do topo. Não encontra os de fieldsets nem de grupos. |
| `validated()`, `submitted()`, `isEmpty()` | ok | |
| `validateField()`, `liveValidate()` | ok | Ambos novos na 3.x. |

### Responder e desenhar

| API | Estado | Nota |
|---|---|---|
| `toArray()` / `jsonSerialize()` | ⚠ | Desde a 3.x mostra o estado atual dos elementos em todos os níveis (`BaseCollection::toArray()`), incluindo os erros postos depois do `isValid()`. Mas o `isValid` do JSON só fica `false` por um erro de um elemento do topo (`_hasElementErrors()`, `:1343`). A view JSON envia também todas as outras variáveis da view, incluindo entidades. |
| `render()` | ✗ | Com fieldsets, desenha só os fieldsets e esquece os elementos do topo, incluindo o `_csrfToken`. |
| `beforeRender`, `afterRender` | ⚠ | Só correm com `$form->render()`, nunca com `{Form->open}…{Form->close}`, que é o que todos usam. |
| `refererUrl()`, `consumeRefererUrl()` | ⚠ | Guardados na sessão pelo nome do formulário: dois separadores com o mesmo formulário pisam-se. Nenhuma aplicação usa. |

### Registo e componente

| API | Estado | Nota |
|---|---|---|
| `Form->get($alias, $options)` | ✗ | Chamado duas vezes para o mesmo formulário lança `RuntimeException`, mesmo com as mesmas opções, porque o componente acrescenta sempre `csrfToken`. |
| `FormRegistry` | ok | |

## 3. Problemas de desenho, por causa

1. **Opções lidas só quando são verdadeiras.** O padrão `if ($config['x'])` está no `Form` e em vários elementos (`Password 'show'`, `Upload 'draggable'`, `Autocomplete 'cache'`). Passar `false` não faz nada. Regra a seguir: uma opção é aplicada quando `!== null`.
2. **O estado do `<form>` é calculado cedo e congelado.** `attributes()` constrói-se na primeira chamada e daí em diante só muda quando cada setter se lembra de o atualizar. Os atributos devem ser calculados no `{Form->open}` a partir do estado nesse momento; os que a aplicação junta (`attrs`) guardam-se à parte.
3. **A validação tem dois sinais**, o `valid` do evento e os erros dos elementos, e é o primeiro que manda. Deve haver uma só regra: o formulário é válido quando nenhum elemento, em lado nenhum, tem erro (nem há um erro do formulário).
4. **Os erros só se encontram no topo.** O `invalidate()` e o `_hasElementErrors()` não descem a fieldsets nem a grupos (o `toArray()` já desce).
5. **A entidade é alterada campo a campo durante a validação.** Por isso o formulário inválido já a deixou meio alterada, os campos técnicos entram nela e um campo ausente passa a `null`.
6. **Um método para várias coisas.** `add()` (elemento, botão ou grupo) e `data()` (ler, ler uma propriedade, substituir).
7. **API morta.** `translate`, `allow`, `deny`, `isValid($callback)`, `startup()` e as chaves de configuração `elements`, `fieldsets`, `groups` e `buttons`.

## 4. Proposta: 3.2, compatível

Nada do que as aplicações fazem hoje muda de significado. Cada item leva um teste.

1. **Opções com `false`.** No construtor, aplicar cada chave quando `!== null`, pelo setter. `'ajax' => false`, `'clear' => false` e `'disable' => false` passam a funcionar.
2. **Atributos calculados ao abrir.** `{Form->open}` calcula `action`, `method`, `form-ajax`, `disabled`, `enctype` e `data-live-validate` a partir do estado nesse momento. `attributes()` passa a guardar só o que a aplicação junta. Um `ajax(false)` no controller passa a funcionar sempre.
3. **Uma só regra de validade.** `isValid()` devolve `false` sempre que algum elemento tem erro, depois do `afterValidation()`, qualquer que seja o `valid` do evento. `invalidate()` passa a funcionar dentro do `afterValidation()`. `$event->data('valid', false)` continua a funcionar, para um erro sem campo.
4. **`invalidate()` em qualquer nível.** Aceita caminhos com pontos: `invalidate('address.postal', …)` num fieldset e `invalidate('items.2.qty', …)` numa linha de grupo. O cálculo da validade, no `isValid()` e no `isValid` do JSON, percorre todos os níveis, como o `toArray()` já faz.
5. **Erro do formulário inteiro.** `$form->error(string $message)` fica no JSON (`form.error`) e o helper mostra-o no topo. Também é este o erro de um `$_FILES` sem `allowFiles`. Com isto o `showModelError()` das aplicações passa a ser: `invalidate($campo, …)` se o campo existe, senão `error(…)`.
6. **`add()` sem armadilha.** `add('nome', [config])` cria um elemento quando o array é uma configuração, ou seja, uma lista associativa com `element`, `type` ou `className`. O grupo fica só para `add('nome', [lista de elementos])` (`array_is_list`) e emite um aviso de obsoleto. Nenhuma aplicação usa `add()` com dois argumentos.
7. **`addElement`, `addFieldset`, `addGroup` e `addButton` devolvem o objeto criado.**
8. **`Form->get()` idempotente.** Com as mesmas opções devolve a mesma instância; só falha quando as opções são diferentes.
9. **Os campos técnicos não entram na entidade.** `_csrfToken` e `___timestamp` (`Form::TECHNICAL_FIELDS`). Feito só para estes dois: um `readOnly` num registo novo grava o seu `value` na entidade de propósito (está documentado), por isso tirá-lo ficou para decisão (secção 7). Na 3.3 deixou de gravar: ver secção 7, ponto 6.
10. ~~**`submittedData()` deixa de alterar o `Request`.**~~ Passa para a 4.0. Os controllers das aplicações leem os campos do formulário diretamente do pedido, sem a chave do formulário (506 leituras de `$this->request->data('campo')`, por exemplo `send_invite` em acertev). Essas leituras dependem deste efeito.
11. **Marcar como obsoletos (`E_USER_DEPRECATED`):**
    - os métodos `translate()`, `allow()`, `deny()` e `startup()`, e o argumento de `isValid($callback)`;
    - as chaves de configuração `elements`, `fieldsets`, `groups` e `buttons`;
    - `flattenData`, a não ser que decidas corrigi-lo (secção 7).

    Na 3.3 deixaram de estar obsoletos: foram retirados, com o `flattenData` e o `duplicate` (secção 7). Uma opção retirada ou um `startup()` definido lançam uma `FormException` que diz o que usar.
12. **Eventos de render.** `Form.beforeRender` e `Form.afterRender` passam a correr também à volta de `{Form->open}…{Form->close}`, ou ficam documentados como exclusivos de `render()` (secção 7).
13. **`render()` com fieldsets** desenha também os elementos do topo e os grupos (bug do `_csrfToken`).

Impacto nas aplicações: nenhum código tem de mudar. Os `toArray()` reescritos e os `showModelError()` passam a poder ser retirados.

## 5. Proposta: 4.0, com quebra

1. **A entidade só é alterada quando o formulário é válido.** A validação trabalha nos valores do formulário. `isValid()`, quando é `true`, aplica-os à entidade de uma vez. Um formulário inválido deixa a entidade como estava.
   - Migração: as aplicações que leem a entidade depois de um `isValid()` falso (raro) passam a ler `$form->value('campo')`.
2. **Um campo que não vem no POST não toca na entidade.** Isto vale para um `disabled`, um `static`, um campo escondido pelo `showWhen` e desativado, e uma password vazia (ver também o ponto 5). As checkboxes e os selects múltiplos já mandam um campo escondido companheiro, por isso continuam a funcionar.
3. **Separar `data()` em três métodos:**
   - `entity()`: a entidade ou o array dados;
   - `value(string $campo)`: o valor já tratado (parse) de um campo;
   - `values(): array`: todos os valores válidos.

   O `'data' => $entidade` do `Form->get()` fica igual.
4. **Remover** o que foi marcado como obsoleto na 3.2, o `type` como sinónimo de `element` (já marcado como compatibilidade) e o recuo silencioso para `Element` com um `element` desconhecido, que passa a lançar uma exceção logo ao carregar.
5. **`submittedData()` deixa de alterar o `Request`** (vinda da 3.2). Migração: `$this->request->data('campo')` passa a `$form->value('campo')`, ou `$this->request->data('form.campo')`.
6. **Password na edição.** Um elemento `password` vazio não altera a entidade (opção `'keepWhenEmpty' => true` por omissão).
7. **Tipos PHP 8** nas assinaturas públicas (`: static`, `?bool`…), mantendo o estilo get/set num só método do resto do core.

Impacto estimado: o ponto 1 muda o comportamento de todos os formulários de edição, mas só em pedidos inválidos, em que as aplicações já fazem `return` sem gravar (o padrão da secção 1). O risco está nas que gravam alguma coisa da entidade mesmo com o formulário inválido; procuro esses casos antes da 4.0.

## 6. Testes antes de mudar

A base da 3.2 são três baterias novas, que ficam também a cobrir os 40 elementos (hoje 10 não aparecem em nenhum teste):

1. **Carregar e desenhar.** Cada elemento é construído e desenhado nos dois temas, com e sem valor. Apanha os erros fatais (`language`, `htmlTag`, optgroups).
2. **Ida e volta.** Valor do modelo → HTML → o que o browser mandaria → `isValid()` → o modelo recebe o mesmo valor. Para cada elemento, em `en` e em `pt`, com `valueAsKey` ligado e desligado. Apanha o Number em `pt`, as datas em `d/m/Y`, o `country`, o `''` das checkboxes e os campos ausentes.
3. **Contrato do Form.** Um teste por linha das tabelas da secção 2: opções com `false`, setters chamados depois da construção, `invalidate()` em cada nível e dentro do `afterValidation()`, o `get()` repetido e o JSON.

Os testes do item 2 que hoje falham por causa de bugs dos elementos ficam marcados como «falha conhecida», com o número do bug, e vão sendo corrigidos à parte da API.

### Estado (2026-12-08)

Escritos em `tests/Form/`:

| Ficheiro | Casos | Falhas conhecidas |
|---|---|---|
| `ElementSmokeTest.php`: cada classe carrega (noutro processo); cada elemento desenha nos dois temas, vazio e com valor, sem avisos | 198 | 7 (`htmlTag`, `language`) |
| `RoundTripTest.php`: ida e volta em `en` e `pt`; `valueAsKey(false)`; um valor vazio continua vazio | 141 | 25 |
| `FormContractTest.php`: o contrato da secção 2 | 29 | 3 |
| `ElementRulesTest.php`: regras dos elementos descritas na documentação | 14 | 11 |

Uma falha conhecida é um caso marcado como incompleto com o seu identificador (`FORM-n`, em `tests/Form/Support/KnownIssues.php`). Quando o bug é corrigido, o caso falha e pede que se tire o identificador, para a correção ficar registada. A suite completa passa (1120 testes, 46 incompletos), também por ordem aleatória.

Já corrigidos na 3.2 (ramo `proposal/form-api`): FORM-20 e 21 (itens 1 e 2), FORM-22 a 24 (itens 3 e 4), FORM-32 (item 5), FORM-25 e 26 (itens 6 e 7), FORM-27 (item 8), FORM-28 (item 9) e FORM-31 (item 13). **Fieldsets removidos já na 3.2** (decisão de 2026-12-09): agrupar campos é trabalho do template. `addFieldset()`, `fieldsets()`, `{Form->fieldset}` e `render`/`get fieldset=` lançam uma `FormException` com a alternativa; o JSON deixou de ter `fieldsets`; o wizard marca os passos a partir do DOM (`fieldset:not(.form-group)`), à espera de uma solução própria para wizards. O `maismls-nxt`, a única aplicação que os usa, fica de fora (vai ser refeito). Item 11 feito, menos o `flattenData` (à espera da decisão 2); nenhuma aplicação usa a API marcada, fora o `4winners_old` (`isValid(function…)`).

O que os testes mudaram na lista de bugs:

- **Novos:**
  - FORM-39: o `textarea` volta com `\r\n` e muda o texto gravado;
  - FORM-40: o `gender` com `valueAsKey(true)` tem as opções invertidas e grava sempre «Male».
- **Mais restritos do que o relatado:**
  - FORM-6, o `''` nas checkboxes: só numa lista com valores marcados; sem nada marcado, a lista fica vazia;
  - FORM-7, um campo ausente põe o modelo a `null`: só com `widget='static'`; `disabled`, `readOnly` e `staticText` mantêm o valor;
  - FORM-3, o Number em `pt`: só números com casas decimais; inteiros grandes fazem bem a ida e volta.
- **Desmentido:** um valor `0` num select é mostrado e devolvido corretamente.
- **Causa encontrada para FORM-27:** o `FormRegistry` guarda as opções já completadas e expandidas, por isso a segunda chamada nunca é igual à primeira, mesmo com as mesmas opções.

## 7. Decisões tuas

1. **Fases.** Avançar com a 3.2 e depois a 4.0 como proposto, ou juntar tudo numa 4.0?
2. ~~**`flattenData`**: corrigir ou retirar?~~ Retirado na 3.3: nenhuma aplicação o usava.
3. **`render()` e os eventos de render**: manter `$form->render()` (usado por `{Form->render form=…}`) e fazer os eventos correr também no `open`/`close`, ou retirar os eventos?
4. ~~**`duplicate()`**: alguém ainda precisa?~~ Retirado na 3.3: copiar um registo é do controller (`$entity->unsetProperty('id'); $entity->isNew(true);`). Usado no appontece (Geography: PublicHolidays e Taxes), que tem de mudar antes de atualizar.
5. **Ponto 1 da 4.0** (a entidade só muda quando o formulário é válido): é a mudança com mais valor e mais risco. Avançamos com ela?
6. ~~**`readOnly` num registo novo**~~: decidido na 3.3. Um `readOnly` mostra o valor da entidade e nunca o escreve, nem o seu `value` num registo novo. O `disabled` mantém o comportamento anterior.
