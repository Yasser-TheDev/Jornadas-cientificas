# 🌍 Suporte Multilíngue do Chatbot

## Idiomas Suportados

O chatbot agora suporta as principais línguas de Moçambique:

### 1. **Português** (Língua Oficial)
- Idioma padrão do sistema
- Usado em toda a interface
- Exemplo: "Quais são minhas cadeiras?"

### 2. **Changana/Tsonga** (Xichangana)
- Falado principalmente no sul de Moçambique
- Províncias: Gaza, Maputo, Inhambane
- Exemplo: "Hi yini swikolo swa mina?"

### 3. **Sena** (Cisena)
- Falado no centro de Moçambique
- Províncias: Sofala, Tete, Zambézia
- Exemplo: "Ndi masukulu anga ati?"

### 4. **Makhuwa** (Emakhuwa)
- Língua mais falada em Moçambique
- Províncias: Nampula, Cabo Delgado, Zambézia, Niassa
- Exemplo: "Ni masukulu aya ahi?"

### 5. **Ndau** (Cindau)
- Falado no centro de Moçambique
- Províncias: Sofala, Manica
- Exemplo: "Ndi masukuru angu ari?"

### 6. **Tswa** (Xitswa)
- Falado no sul de Moçambique
- Províncias: Inhambane, Gaza
- Exemplo: "Hi yini swikolo swa mina?"

### 7. **Inglês** (Segunda Língua Oficial)
- Usado em contextos acadêmicos e profissionais
- Exemplo: "What are my subjects?"

---

## Como Funciona

### Detecção Automática de Idioma

O chatbot usa IA para:
1. **Detectar** automaticamente o idioma da pergunta
2. **Responder** no mesmo idioma que o aluno usou
3. **Manter** o contexto educacional em qualquer idioma

### Exemplos de Uso

#### Exemplo 1: Pergunta em Português
```
Aluno: "Qual é meu progresso em Matemática?"
Chatbot: "Olá! Seu progresso em Matemática I é de 75%. 
Você completou 15 de 20 aulas. Continue assim!"
```

#### Exemplo 2: Pergunta em Changana
```
Aluno: "Ku fambile njhani eka Matematica?"
Chatbot: "Xewani! Ku famba ka wena eka Matematica I i 75%. 
U hetisile 15 eka 20 wa swikolo. Tshama u famba kahle!"
```

#### Exemplo 3: Pergunta em Makhuwa
```
Aluno: "Ni okhala ntthu eka Matematica?"
Chatbot: "Salama! Okhala wa hina eka Matematica I ni 75%. 
Omala masukulu 15 eka 20. Endelea okhala!"
```

#### Exemplo 4: Pergunta em Inglês
```
Aluno: "What is my progress in Mathematics?"
Chatbot: "Hello! Your progress in Mathematics I is 75%. 
You have completed 15 out of 20 lessons. Keep it up!"
```

#### Exemplo 5: Mistura de Idiomas
```
Aluno: "Hi yini swikolo swa mina? (Quais são minhas cadeiras?)"
Chatbot: "Xewani! U nghenisiwile eka swikolo leswi landzelaka:
- Matemática I (75% ku fambile)
- Física I (60% ku fambile)
- Química I (80% ku fambile)"
```

---

## Funcionalidades Multilíngues

### ✅ O que o Chatbot Pode Fazer em Qualquer Idioma

1. **Listar cadeiras matriculadas**
   - PT: "Quais são minhas cadeiras?"
   - XC: "Hi yini swikolo swa mina?"
   - EN: "What are my subjects?"

2. **Mostrar progresso**
   - PT: "Qual é meu progresso?"
   - XC: "Ku fambile njhani?"
   - EN: "What is my progress?"

3. **Informar sobre avaliações**
   - PT: "Tenho avaliações pendentes?"
   - XC: "Ndzi ni swikambelo swo sala?"
   - EN: "Do I have pending assessments?"

4. **Explicar conteúdos**
   - PT: "Pode me explicar sobre derivadas?"
   - XC: "U nga ndzi hlamusela hi derivadas?"
   - EN: "Can you explain derivatives?"

5. **Dar motivação e apoio**
   - PT: "Estou com dificuldades"
   - XC: "Ndzi ni swiphiqo"
   - EN: "I'm having difficulties"

---

## Configuração

### Para Administradores

O suporte multilíngue está **ativado por padrão** e não requer configuração adicional.

### Personalização

Se quiser adicionar mais idiomas ou ajustar as instruções, edite o arquivo:
```
classes/ChatbotService.php
```

Procure pela seção `INSTRUÇÕES IMPORTANTES SOBRE IDIOMAS` no método `buildPrompt()`.

---

## Benefícios do Suporte Multilíngue

### 1. **Inclusão Linguística**
- Alunos podem usar sua língua materna
- Reduz barreiras de comunicação
- Aumenta conforto e confiança

### 2. **Melhor Compreensão**
- Explicações mais claras na língua nativa
- Reduz mal-entendidos
- Facilita o aprendizado

### 3. **Respeito Cultural**
- Valoriza a diversidade linguística de Moçambique
- Promove identidade cultural
- Inclusão de comunidades rurais

### 4. **Acessibilidade**
- Alunos com menos domínio do português podem participar
- Reduz desigualdades educacionais
- Democratiza o acesso à educação

---

## Limitações

### O que o Chatbot NÃO Faz

1. **Tradução de Materiais**
   - Não traduz aulas ou anexos
   - Apenas responde perguntas no idioma usado

2. **Correção Gramatical**
   - Não corrige erros de escrita
   - Foca no conteúdo da pergunta

3. **Ensino de Idiomas**
   - Não é um professor de línguas
   - Foca em apoio educacional

---

## Dicas para Alunos

### Como Obter Melhores Respostas

1. **Use seu idioma preferido**
   - Não precisa forçar o português
   - O chatbot entende várias línguas

2. **Seja claro na pergunta**
   - Perguntas diretas funcionam melhor
   - Exemplo: "Qual é meu progresso?" em vez de "Como estou?"

3. **Misture idiomas se necessário**
   - Pode usar termos técnicos em português
   - Exemplo: "Hi yini ku fambile ka mina eka Matemática?"

4. **Experimente diferentes formas**
   - Se não entender a resposta, reformule
   - Tente em outro idioma

---

## Exemplos Práticos por Idioma

### Português
```
"Quais são minhas cadeiras?"
"Qual é meu progresso em Física?"
"Tenho avaliações pendentes?"
"Pode me explicar sobre [tópico]?"
"Como posso melhorar minha nota?"
```

### Changana (Xichangana)
```
"Hi yini swikolo swa mina?"
"Ku fambile njhani eka Fisica?"
"Ndzi ni swikambelo swo sala?"
"U nga ndzi hlamusela hi [tópico]?"
"Ndzi nga antswisa njhani mpimo wa mina?"
```

### Makhuwa (Emakhuwa)
```
"Ni masukulu aya ahi?"
"Ni okhala ntthu eka Fisica?"
"Ni na masukulu ya okhala?"
"Onihlapela hi [tópico]?"
"Ni okhala njhani mpimo wanyu?"
```

### Inglês
```
"What are my subjects?"
"What is my progress in Physics?"
"Do I have pending assessments?"
"Can you explain [topic]?"
"How can I improve my grade?"
```

---

## Suporte Técnico

### Problemas com Idiomas

Se o chatbot não responder no idioma correto:

1. **Verifique a clareza da pergunta**
   - Use frases completas
   - Evite abreviações excessivas

2. **Tente reformular**
   - Use palavras diferentes
   - Seja mais específico

3. **Use português como fallback**
   - Se houver dúvida, use português
   - O chatbot sempre entende português

### Reportar Problemas

Se encontrar problemas com traduções ou respostas:
1. Anote a pergunta exata que fez
2. Anote a resposta recebida
3. Informe ao administrador do sistema

---

## Futuras Melhorias

Planejamos adicionar:

1. **Mais idiomas locais**
   - Nyanja
   - Yao
   - Swahili

2. **Tradução de interface**
   - Menu em múltiplos idiomas
   - Notificações multilíngues

3. **Preferência de idioma**
   - Salvar idioma preferido do aluno
   - Usar automaticamente

4. **Materiais multilíngues**
   - Legendas em vídeos
   - Resumos em línguas locais

---

## Conclusão

O suporte multilíngue torna o chatbot mais **inclusivo**, **acessível** e **culturalmente relevante** para todos os alunos de Moçambique, independentemente de sua língua materna.

**Experimente conversar com o chatbot no seu idioma preferido!** 🌍🇲🇿
