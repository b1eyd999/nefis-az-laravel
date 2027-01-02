<?php

/*
 * Twelve articles for January 2027, in all three languages.
 *
 * The topics come from what people type into Google before they reach the
 * shop: what to write, whom to give what, how many chocolates a xonça needs.
 * The same rule as before: nothing here promises what the site does not
 * already say. No prices, no delivery methods that may be switched off, and
 * the earliest date is always left to the order page.
 *
 * `designs` are slug prefixes; `cover` is a file in data/blog-covers.
 */
return [
    [
        'emoji' => '❤️',
        'date' => '2027-01-02 12:00',
        'cover' => '2027-14-fevral.jpg',
        'designs' => ['hekaye', 'love-is-red', 'love-story-vol-1'],
        'slug' => '14-fevral-ucun-sozler',
        'topic' => '14 Fevral',
        'title' => '14 Fevral üçün sözlər: sevgiliyə nə yazmaq',
        'meta_title' => '14 Fevral üçün sevgi sözləri: 20 qısa yazı | Nefis',
        'meta_description' => 'Sevgililər günü üçün qısa sözlər: yeni münasibətə, uzun illərin sevgisinə, uzaqda olana və zarafat sevənə. Hansını harada yazmaq lazımdır.',
        'excerpt' => '14 Fevralda hamı eyni üç sözü yazır. Aşağıda münasibətinizin yaşına görə ayrılmış 20 qısa yazı var: götürün və bir detalı özünüzünkü ilə əvəz edin.',
        'body' => <<<'MD'
## Yeni tanış olmusunuzsa

Münasibət təzədirsə, böyük vədlər qarşı tərəfi çaşdıra bilər. Yüngül və səmimi yazın:

- «Yaxşı ki, o gün gecikdin»
- «Səninlə kofe daha dadlıdır»
- «Hələ çox şey danışmalıyıq»
- «Ən sevdiyim bildiriş səndən gələndir»
- «Bu, birinci 14 Fevralımızdır»

## Bir neçə ildir birlikdəsinizsə

Burada tarix və yer adı tərifdən güclüdür:

- «Hər şey o axşam başladı» və altında tarix
- «Eyni küçə, eyni biz»
- «Yenə səni seçərdim»
- «Evim sən olan yerdir»
- «Min dəfə dalaşdıq, min bir dəfə barışdıq»

## Aranızda məsafə varsa

- «Aramızda yalnız xəritə var»
- «Saat qurşağı başqa, ürək eyni»
- «Növbəti görüşə qədər bunu ye»
- «Uzaqdan da yanındayam»
- «Qayıdanda yarısını mənə saxla»

## Ciddi sözləri sevmirsə

- «Şokoladı bölüşürəm, deməli ciddidir»
- «Pultu sənə verirəm. Bir günlük»
- «Haqlısan. Bu gün»
- «Səni şokolad qədər sevirəm, bu isə çoxdur»
- «Son tikə sənindir»

## Yazını necə özünüzünkü etmək olar

Siyahıdan birini seçin və içinə yalnız ikinizin bildiyi bir şey qoyun: ad, küçə, tarix, film. «Hər şey o axşam başladı» yaxşıdır, altında tarix olanda isə artıq yalnız sizindir.

Qapaqda üç-dörd söz yaxşı oxunur. Ürəyinizdə bir səhifəlik söz varsa, onu qapağa sıxmayın: qısa cümlə qapaqda qalsın, qalanını [polaroid məktuba](/mektub) yazın.

## Nə vaxt sifariş etmək lazımdır

Qutular əl ilə hazırlanır və 14 Fevraldan əvvəlki günlər ilin ən sıx günlərindəndir. Ən tez hansı günü seçə biləcəyinizi sifariş səhifəsi özü göstərir. Son günə saxlamayın: şəkli və sözləri tələsik seçmək ən çox peşman olunan hissədir.

Dizaynları [14 Fevral hədiyyələri](/hediyye/14-fevral) səhifəsində toplamışıq.
MD,
        'faq' => [
            ['q' => '14 Fevralda uzun mətn yazmaq olar?', 'a' => 'Dizayndan asılıdır. «Love Story» və «I love» kimi dizaynlarda geniş mətn yeri var, başqalarında isə bir cümlə daha yaxşı görünür. Uzun mətn üçün qutunun içinə polaroid məktub qoymaq olar.'],
            ['q' => 'Sözləri başqa dildə yazmaq olar?', 'a' => 'Olar. Yazdıqca hərflərin qapaqda necə göründüyünü ekranda görürsünüz.'],
            ['q' => 'Şəklimiz yoxdursa nə edək?', 'a' => 'Şəkilsiz dizayn seçin: «Love is…» seriyasında yalnız sözləriniz olur, ulduz xəritəsində isə tanış olduğunuz gecənin səması.'],
        ],
        'ru' => [
            'slug' => 'slova-na-14-fevralya',
            'topic' => '14 февраля',
            'title' => 'Слова на 14 февраля: что написать любимому человеку',
            'meta_title' => 'Что написать на 14 февраля: 20 коротких фраз | Nefis',
            'meta_description' => 'Короткие слова ко Дню влюблённых: для новых отношений, для давних, для тех, кто далеко, и для тех, кто любит шутки. И куда их написать.',
            'excerpt' => '14 февраля все пишут одни и те же три слова. Ниже 20 коротких фраз, разложенных по возрасту отношений: возьмите одну и замените в ней одну деталь на свою.',
            'body' => <<<'MD'
## Если вы недавно вместе

Большие обещания в начале отношений могут смутить. Пишите легко и честно:

- «Хорошо, что ты тогда опоздал»
- «С тобой кофе вкуснее»
- «Нам ещё столько всего обсудить»
- «Моё любимое уведомление — от тебя»
- «Это наше первое 14 февраля»

## Если вы вместе уже несколько лет

Здесь дата и название места сильнее комплимента:

- «Всё началось в тот вечер» и дата под ней
- «Та же улица, те же мы»
- «Я бы снова выбрал тебя»
- «Мой дом там, где ты»
- «Тысячу раз поссорились, тысячу один помирились»

## Если между вами расстояние

- «Между нами только карта»
- «Часовой пояс другой, сердце то же»
- «Ешь это до следующей встречи»
- «Я рядом, даже издалека»
- «Оставь мне половину к возвращению»

## Если человек не любит серьёзных слов

- «Делюсь шоколадом, значит, всё серьёзно»
- «Отдаю тебе пульт. На один день»
- «Ты прав. Сегодня»
- «Люблю тебя как шоколад, а это много»
- «Последний кусочек твой»

## Как сделать фразу своей

Выберите одну и добавьте то, что понятно только вам двоим: имя, улицу, дату, фильм. «Всё началось в тот вечер» — хорошая фраза, а с датой под ней она уже только ваша.

На крышке хорошо читаются три-четыре слова. Если сказать хочется целую страницу, не втискивайте её: короткая фраза пусть останется на крышке, остальное напишите в [полароид-письме](/ru/mektub).

## Когда заказывать

Коробки делаются вручную, а дни перед 14 февраля одни из самых загруженных в году. Ближайшую доступную дату показывает сама страница заказа. Не оставляйте на последний день: фото и слова, выбранные в спешке, потом жалко больше всего.

Дизайны собраны на странице [подарков на 14 февраля](/ru/podarki/14-fevralya).
MD,
            'faq' => [
                ['q' => 'Можно ли написать длинный текст?', 'a' => 'Зависит от дизайна. В «Love Story» и «I love» места под текст много, в других лучше смотрится одна фраза. Для длинного текста в коробку можно положить полароид-письмо.'],
                ['q' => 'Можно написать на другом языке?', 'a' => 'Можно. Пока вы печатаете, на экране видно, как буквы ложатся на крышку.'],
                ['q' => 'А если у нас нет общего фото?', 'a' => 'Выберите дизайн без фотографии: в серии «Love is…» только ваши слова, а на карте звёзд — небо той ночи, когда вы познакомились.'],
            ],
        ],
        'en' => [
            'slug' => 'valentines-day-messages',
            'topic' => 'Valentine\'s Day',
            'title' => 'Valentine\'s Day messages: what to write to the one you love',
            'meta_title' => 'Short Valentine\'s messages: 20 lines to use | Nefis',
            'meta_description' => 'Short lines for Valentine\'s Day: for a new relationship, a long one, a long-distance one, and for someone who prefers a joke. And where to write them.',
            'excerpt' => 'On 14 February everyone writes the same three words. Here are 20 short lines sorted by how long you have been together: take one and swap a single detail for your own.',
            'body' => <<<'MD'
## If you have just met

Big promises can be a lot this early. Keep it light and honest:

- "Glad you were late that day"
- "Coffee tastes better with you"
- "We still have so much to talk about"
- "My favourite notification is yours"
- "Our first 14 February"

## If it has been a few years

Here a date or a place name beats a compliment:

- "It all started that evening", with the date underneath
- "Same street, same us"
- "I would choose you again"
- "Home is where you are"
- "A thousand arguments, a thousand and one peace talks"

## If there is distance between you

- "Only a map between us"
- "Different time zone, same heart"
- "Eat this until we meet again"
- "Next to you, even from here"
- "Save me half for when I am back"

## If they dislike serious words

- "I am sharing chocolate, so this is serious"
- "The remote is yours. For one day"
- "You are right. Today"
- "I love you like chocolate, and that is a lot"
- "The last piece is yours"

## Making a line your own

Pick one and add something only the two of you know: a name, a street, a date, a film. "It all started that evening" is a good line; with the date under it, it belongs to you alone.

Three or four words read well on a lid. If you have a page to say, do not squeeze it in: keep the short line on the lid and put the rest in a [polaroid letter](/en/mektub).

## When to order

Boxes are made by hand, and the days before 14 February are among the busiest of the year. The order page shows the earliest day you can choose. Do not leave it to the last one: a photo and words picked in a hurry are what people regret most.

The designs are gathered on the [Valentine's Day gifts](/en/gifts/valentines-day) page.
MD,
            'faq' => [
                ['q' => 'Can I write a long text?', 'a' => 'It depends on the design. "Love Story" and "I love" have plenty of room; on others a single line looks better. For a long text, add a polaroid letter inside the box.'],
                ['q' => 'Can I write in another language?', 'a' => 'Yes. As you type, the screen shows how the letters sit on the lid.'],
                ['q' => 'What if we have no photo together?', 'a' => 'Choose a design without one: the "Love is…" series carries only your words, and the star map shows the sky of the night you met.'],
            ],
        ],
    ],
    [
        'emoji' => '🎂',
        'date' => '2027-01-02 11:00',
        'cover' => '2027-ad-gunu.jpg',
        'designs' => ['baby-vol-1', 'netflix', 'google'],
        'slug' => 'ad-gunu-ucun-qisa-sozler',
        'topic' => 'Ad günü',
        'title' => 'Ad günü üçün qısa təbriklər: kimə nə yazmaq',
        'meta_title' => 'Ad günü təbriki: qısa və orijinal sözlər | Nefis',
        'meta_description' => 'Anaya, ataya, dosta, uşağa və həmkara ad günü üçün qısa təbriklər. Kart, mesaj və hədiyyə qutusu üçün hazır nümunələr.',
        'excerpt' => '«Can sağlığı, uzun ömür» hamıya yaraşır, ona görə heç kimin yadında qalmır. Kimə yazdığınıza görə ayrılmış qısa təbriklər.',
        'body' => <<<'MD'
## Əvvəl bir sual: bu adamı necə tanıyırsınız

Yaxşı təbrik arzudan yox, müşahidədən başlayır. Yazmazdan əvvəl bir cümləni tamamlayın: «O, həmişə…». Həmişə gecikir? Həmişə birinci zəng vurur? Həmişə son tikəni sizə saxlayır? Təbrikiniz elə budur.

## Anaya və ataya

- «Hələ də ən yaxşı məsləhəti sən verirsən»
- «Ana, çayın dadı yalnız səndə alınır»
- «Ata, maşını da, həyatı da sən öyrətdin»
- «Gec başa düşdüm, haqlı idin»

## Dosta

- «Bütün axmaq fikirlərimin şahidi»
- «Yaş artır, ağıl hələ yoldadır»
- «Məktəbdən bəri eyni zarafat»
- «Sən olmasan, kimə zəng edərdim?»

## Uşağa

Uşaq üçün yazını böyüklər oxuyacaq, amma o, öz adını axtaracaq. Adı böyük yazın, yaşı rəqəmlə göstərin:

- «Aylin 5 yaşındadır!»
- «Bu qutunun sahibi: Murad»
- «Bu gün qaydaları Nərmin qoyur»

## Həmkara

Burada şəxsi zarafat riskli ola bilər: qutunu bütün otaq görəcək. Sakit və isti yazın:

- «Yaxşı ki, bir komandadayıq»
- «Bu gün iclas yoxdur, şokolad var»

## Zarafatı dizayn özü etsin

Söz tapa bilmirsinizsə, ideyanı dizayndan götürün. Netflix üslubunda afişada hədiyyə alan baş rolda olur. Google axtarışı üslubunda isə axtarış sətrinə onun haqqında ən çox verilən sualı yazırsınız. Belə qutularda bir cümlə kifayətdir.

Başqa fikirlər [ad günü hədiyyələri](/hediyye/ad-gunu) səhifəsindədir.
MD,
        'faq' => [
            ['q' => 'Ad günü təbriki nə qədər uzun olmalıdır?', 'a' => 'Qapaqda üç-dörd söz yaxşı görünür. Kartda və ya polaroid məktubda iki-üç cümlə kifayətdir.'],
            ['q' => 'Yaşı yazmaq lazımdır?', 'a' => 'Uşaqlar üçün mütləq, onlar yaşları ilə fəxr edirlər. Böyüklərdə yalnız o adamın özü bu barədə zarafat edirsə.'],
            ['q' => 'Sürpriz olsun deyə ünvanına göndərmək olar?', 'a' => 'Olar. Qutuya qiymət etiketi qoyulmur. Hansı çatdırılma üsullarının açıq olduğunu sifariş səhifəsi göstərir.'],
        ],
        'ru' => [
            'slug' => 'korotkie-pozdravleniya-s-dnem-rozhdeniya',
            'topic' => 'День рождения',
            'title' => 'Короткие поздравления с днём рождения: кому что написать',
            'meta_title' => 'Короткие поздравления с днём рождения, не как у всех | Nefis',
            'meta_description' => 'Короткие поздравления маме, папе, другу, ребёнку и коллеге. Готовые примеры для открытки, сообщения и подарочной коробки.',
            'excerpt' => '«Здоровья и долгих лет» подходит всем, поэтому никому не запоминается. Короткие поздравления, разложенные по тому, кому вы пишете.',
            'body' => <<<'MD'
## Сначала один вопрос: каким вы знаете этого человека

Хорошее поздравление начинается не с пожелания, а с наблюдения. Закончите фразу «Он всегда…». Всегда опаздывает? Всегда звонит первым? Всегда оставляет вам последний кусочек? Это и есть ваше поздравление.

## Маме и папе

- «Лучшие советы до сих пор твои»
- «Мама, такой чай получается только у тебя»
- «Папа, и машину, и жизнь водить научил ты»
- «Поздно понял, но ты был прав»

## Другу

- «Свидетелю всех моих глупых идей»
- «Возраст растёт, ум ещё в пути»
- «Та же шутка со школы»
- «Кому бы я звонил, если бы не ты?»

## Ребёнку

Надпись прочитают взрослые, но ребёнок будет искать своё имя. Напишите его крупно, а возраст цифрой:

- «Айлин 5 лет!»
- «Хозяин этой коробки — Мурад»
- «Сегодня правила придумывает Нармин»

## Коллеге

Личная шутка здесь рискованна: коробку увидит весь кабинет. Пишите спокойно и тепло:

- «Хорошо, что мы в одной команде»
- «Сегодня без совещаний, зато с шоколадом»

## Пусть пошутит сам дизайн

Если слова не находятся, возьмите идею у дизайна. На афише в стиле Netflix именинник в главной роли. В дизайне под поиск Google вы вписываете в строку самый частый вопрос о нём. На таких коробках хватает одной фразы.

Другие идеи на странице [подарков на день рождения](/ru/podarki/na-den-rozhdeniya).
MD,
            'faq' => [
                ['q' => 'Какой длины должно быть поздравление?', 'a' => 'На крышке хорошо смотрятся три-четыре слова. В открытке или полароид-письме достаточно двух-трёх предложений.'],
                ['q' => 'Нужно ли писать возраст?', 'a' => 'Детям обязательно, они им гордятся. Взрослым — только если человек сам об этом шутит.'],
                ['q' => 'Можно отправить сразу имениннику, чтобы был сюрприз?', 'a' => 'Можно. Ценник в коробку не кладётся. Какие способы доставки сейчас доступны, видно на странице заказа.'],
            ],
        ],
        'en' => [
            'slug' => 'short-birthday-messages',
            'topic' => 'Birthday',
            'title' => 'Short birthday messages: what to write, and to whom',
            'meta_title' => 'Short birthday messages that are not generic | Nefis',
            'meta_description' => 'Short birthday messages for a parent, a friend, a child and a colleague. Ready examples for a card, a text or a gift box.',
            'excerpt' => '"Health and long life" suits everyone, which is why no one remembers it. Short messages sorted by who you are writing to.',
            'body' => <<<'MD'
## One question first: how do you know this person

A good message starts with something you have noticed, not with a wish. Finish the sentence "They always…". Always late? Always the first to call? Always leaves you the last piece? That is your message.

## For a parent

- "You still give the best advice"
- "Mum, tea only tastes like this at yours"
- "Dad, you taught me to drive, and the rest"
- "It took me a while, but you were right"

## For a friend

- "Witness to all my bad ideas"
- "Older, yes. Wiser, on the way"
- "Same joke since school"
- "Who would I call if not you?"

## For a child

Adults will read the words, but the child will look for their own name. Make it big and give the age as a number:

- "Aylin is 5!"
- "This box belongs to Murad"
- "Today Narmin makes the rules"

## For a colleague

A private joke is risky here, because the whole office will see the box. Keep it calm and warm:

- "Glad we are on the same team"
- "No meetings today, only chocolate"

## Let the design make the joke

If the words will not come, borrow the idea from the design. On a Netflix-style poster the birthday person has the leading role. On the Google-search design you type the question people ask about them most. One line is enough on boxes like these.

More ideas are on the [birthday gifts](/en/gifts/birthday-gift) page.
MD,
            'faq' => [
                ['q' => 'How long should a birthday message be?', 'a' => 'Three or four words look good on a lid. In a card or a polaroid letter, two or three sentences are enough.'],
                ['q' => 'Should I mention the age?', 'a' => 'For children always, they are proud of it. For adults, only if they joke about it themselves.'],
                ['q' => 'Can it go straight to them as a surprise?', 'a' => 'Yes. No price tag goes in the box. The order page shows which delivery options are open at the moment.'],
            ],
        ],
    ],
    [
        'emoji' => '💍',
        'date' => '2027-01-02 10:00',
        'cover' => '2027-xonca.jpg',
        'designs' => ['xonca-'],
        'slug' => 'xoncaya-nece-sokolad-lazimdir',
        'topic' => 'Xonça və nişan',
        'title' => 'Xonçaya neçə şokolad lazımdır: sadə hesab',
        'meta_title' => 'Xonça şokoladı: neçə ədəd və nə yazmaq | Nefis',
        'meta_description' => 'Nişan, hinayaxdı və toy xonçası üçün neçə şokolad sifariş etmək, hansı dizaynı seçmək və üstünə nə yazmaq. Sadə hesablama və yoxlama siyahısı.',
        'excerpt' => 'Az sifariş etsəniz, xonça boş görünür, çox etsəniz, artıq qalır. Sayı əvvəlcədən necə hesablamaq və üstünə nə yazmaq.',
        'body' => <<<'MD'
## Əvvəl qərar verin: bəzək, yoxsa pay

Xonçadakı şokoladın iki işi ola bilər və say bundan asılıdır.

- **Yalnız bəzəkdir.** Onda sayı xonçanın ölçüsü müəyyən edir: kiçik xonçaya 20–30, böyüyünə 50-dən çox şokolad gedir.
- **Qonaqlara paylanacaq.** Onda sayı qonaqlar müəyyən edir: hər qonağa bir ədəd və üstəlik ehtiyat.

İkisi birdirsə, böyük rəqəmi götürün.

## Ehtiyat niyə lazımdır

Siyahıda olmayan qonaq mütləq gəlir, uşaqlar ikincisini istəyir, bir-iki ədəd isə xatirə kimi evdə qalır. Qonaqların sayına təxminən onda bir əlavə edin: 60 qonaq üçün 66 ədəd rahat rəqəmdir.

## Xonçanı evdə ölçün

Dəqiq bilmirsinizsə, sadə yol var. Xonçanın içini ölçün, kağızdan qutu boyda bir neçə düzbucaqlı kəsin və düzün. Beş dəqiqəyə həm sayı, həm də necə düzüləcəyini görəcəksiniz. Ortada gül, üzük qutusu və ya şam olacaqsa, onun yerini əvvəlcədən boş saxlayın.

## Üstünə nə yazmaq

Xonça şokoladı kiçikdir, ona görə yazı qısa olmalıdır. Adətən üç şey kifayət edir:

- iki ad və ya baş hərflər;
- mərasimin adı: nişan, hinayaxdı, toy;
- tarix.

Adların yazılışını hər iki ailə ilə yoxlayın. Bu, xırda görünür, amma çap olunandan sonra düzəltmək mümkün deyil.

## Rəngi xonçadan seçin

Qızılı xonçanın yanında qızılı çərçivə və monoqram dəst kimi görünür. Ağ, çiçəkli xonçaya ağ çiçək, evkalipt və ya lavanda yaraşır. Tünd bordo və gecə mavisi isə ağ fonda seçilir. Bütün xonçanı bir dizaynda saxlayın: fərqli qutular dağınıq görünür.

## Vaxtı necə planlaşdırmaq

Xonça sifarişi çox sayda olduğu üçün tarixdən ən azı bir həftə əvvəl yazın. Daha əvvəl olsa, yaxşıdır: adları və tarixi sakit yoxlamağa vaxt qalır.

Bütün dizaynlar [xonça səhifəsindədir](/xonca).
MD,
        'faq' => [
            ['q' => 'Minimum say varmı?', 'a' => 'Dəqiq sayı xonçanın ölçüsünə görə özünüz seçirsiniz. Bilmirsinizsə, xonçanın ölçüsünü bizə yazın, birlikdə hesablayaq.'],
            ['q' => 'Xonça şokoladına şəkil qoymaq olar?', 'a' => 'Bəli, «Cütlük şəkli» dizaynında şəkliniz, altında isə adlarınız və tarix olur.'],
            ['q' => 'Nişan və toy üçün eyni dizaynı götürmək olar?', 'a' => 'Olar, yalnız mərasimin adını və tarixi dəyişin. Eyni üslub iki günü bir hekayə kimi birləşdirir.'],
        ],
        'ru' => [
            'slug' => 'skolko-shokolada-nuzhno-na-honchu',
            'topic' => 'Хонча и помолвка',
            'title' => 'Сколько шоколада нужно на хончу: простой расчёт',
            'meta_title' => 'Шоколад на хончу: сколько штук и что написать | Nefis',
            'meta_description' => 'Сколько шоколадок заказать на хончу для помолвки, хны или свадьбы, какой дизайн выбрать и что написать. Простой расчёт и список для проверки.',
            'excerpt' => 'Закажете мало — хонча выглядит пустой, много — останется лишнее. Как посчитать заранее и что написать сверху.',
            'body' => <<<'MD'
## Сначала решите: украшение или угощение

У шоколада на хонче может быть две задачи, и от этого зависит количество.

- **Только украшение.** Тогда считаем по размеру хончи: на маленькую идёт 20–30 штук, на большую больше 50.
- **Раздать гостям.** Тогда считаем по гостям: по одной каждому и ещё запас.

Если верно и то и другое, берите большее число.

## Зачем нужен запас

Обязательно придёт гость, которого не было в списке, дети попросят по второй, а пару штук оставят дома на память. Добавьте к числу гостей примерно десятую часть: на 60 гостей спокойно берите 66 штук.

## Измерьте хончу дома

Если точного числа нет, есть простой способ. Измерьте хончу внутри, вырежьте из бумаги несколько прямоугольников размером с коробочку и разложите. За пять минут увидите и количество, и раскладку. Если в центре будут цветы, коробка с кольцами или свеча, сразу оставьте под них место.

## Что написать

Шоколад для хончи маленький, поэтому текст должен быть коротким. Обычно хватает трёх вещей:

- два имени или инициалы;
- название дня: помолвка, хна, свадьба;
- дата.

Проверьте написание имён с обеими семьями. Кажется мелочью, но после печати исправить уже нельзя.

## Цвет берите от хончи

Рядом с золотой хончой золотая рамка и монограмма смотрятся как комплект. К белой с цветами подойдут белые цветы, эвкалипт или лаванда. Тёмно-бордовый и ночной синий выделяются на белом. Держите всю хончу в одном дизайне: разные коробочки выглядят вразнобой.

## Как рассчитать время

В заказе на хончу много штук, поэтому пишите минимум за неделю до даты. Раньше ещё лучше: останется время спокойно проверить имена и дату.

Все дизайны на странице [хончи](/ru/xonca).
MD,
            'faq' => [
                ['q' => 'Есть ли минимальное количество?', 'a' => 'Точное число вы выбираете сами по размеру хончи. Если не уверены, напишите нам её размер, посчитаем вместе.'],
                ['q' => 'Можно поставить на шоколад фото?', 'a' => 'Да, в дизайне «Cütlük şəkli» ваше фото, а под ним имена и дата.'],
                ['q' => 'Можно взять один дизайн на помолвку и на свадьбу?', 'a' => 'Можно, поменяйте только название дня и дату. Один стиль связывает два дня в одну историю.'],
            ],
        ],
        'en' => [
            'slug' => 'how-many-chocolates-for-a-khoncha',
            'topic' => 'Khoncha and engagement',
            'title' => 'How many chocolates a khoncha needs: a simple count',
            'meta_title' => 'Khoncha chocolates: how many and what to write | Nefis',
            'meta_description' => 'How many chocolates to order for an engagement, henna night or wedding khoncha, which design to pick and what to write. A simple count and a checklist.',
            'excerpt' => 'Too few and the tray looks empty, too many and you are left with extras. How to work out the number in advance, and what to put on top.',
            'body' => <<<'MD'
## Decide first: decoration or favour

A khoncha is the decorated tray brought to an Azerbaijani engagement, henna night or wedding. The chocolates on it can do two jobs, and the number depends on which.

- **Decoration only.** Count by the tray: a small one takes 20–30, a large one more than 50.
- **Given to guests.** Count by the guests: one each, plus spares.

If both are true, take the larger number.

## Why you need spares

Someone who was not on the list always comes, children ask for a second one, and a couple stay at home as a keepsake. Add about a tenth to the number of guests: for 60 guests, 66 is a comfortable number.

## Measure the tray at home

If you are not sure, there is an easy way. Measure the inside of the tray, cut a few paper rectangles the size of the box and lay them out. In five minutes you see both the number and the arrangement. If flowers, a ring box or a candle go in the middle, leave that space empty from the start.

## What to write

Khoncha chocolates are small, so the text has to be short. Three things are usually enough:

- two names, or initials;
- the occasion: engagement, henna night, wedding;
- the date.

Check the spelling of the names with both families. It sounds minor, but nothing can be corrected after printing.

## Take the colour from the tray

Beside a gold tray, a gold frame or monogram looks like a set. A white tray with flowers suits white blossom, eucalyptus or lavender. Deep burgundy and midnight blue stand out on white. Keep the whole tray in one design: mixed boxes look untidy.

## Planning the time

A khoncha order is many pieces, so write at least a week before the date. Earlier is better still: it leaves time to check the names calmly.

All the designs are on the [khoncha page](/en/xonca).
MD,
            'faq' => [
                ['q' => 'Is there a minimum number?', 'a' => 'You choose the exact number yourself, by the size of the tray. If you are unsure, send us its size and we will count together.'],
                ['q' => 'Can a photo go on the chocolate?', 'a' => 'Yes, the "Cütlük şəkli" design carries your photo with the names and date underneath.'],
                ['q' => 'Can the engagement and the wedding share a design?', 'a' => 'Yes, just change the occasion and the date. One style ties the two days into one story.'],
            ],
        ],
    ],
    [
        'emoji' => '📚',
        'date' => '2027-01-02 09:00',
        'cover' => '2027-muellim.jpg',
        'designs' => ['kinder-vol-2', 'alyonka-origin'],
        'slug' => 'muellime-hediyye-nece-secilir',
        'topic' => 'Müəllimə',
        'title' => 'Müəllimə hədiyyə necə seçilir: sinifdən və ya bir şagirddən',
        'meta_title' => 'Müəllimə nə hədiyyə etmək: fikirlər və sözlər | Nefis',
        'meta_description' => 'Müəllimə hədiyyə seçərkən nəyə baxmaq: sinifdən birlikdə hədiyyə, bir şagirddən hədiyyə, nə yazmaq və nədən qaçmaq lazımdır.',
        'excerpt' => 'Müəllimə hədiyyədə əsas məsələ qiymət deyil, onu narahat vəziyyətə salmamaqdır. Sinifdən birlikdə nə etmək, təkbaşına nə vermək və nə yazmaq.',
        'body' => <<<'MD'
## Təvazökar hədiyyə niyə daha yaxşıdır

Bahalı hədiyyə müəllimi çətin vəziyyətdə qoyur: onu qəbul etmək narahatdır, qaytarmaq isə ayıbdır. Digər valideynlər də özlərini pis hiss edə bilər. Kiçik, şəxsi və bölüşülə bilən bir şey bu problemi yaratmır. Məktəbinizin hədiyyə barədə qaydası varsa, əvvəlcə onu öyrənin.

## Sinif birlikdə edirsə

Ən yadda qalan hədiyyə adətən hamının iştirak etdiyidir:

- Sinfin birgə şəklini seçin: hamının üzü görünsün, müəllim ortada olsun.
- Qapağa sinfin adını və tədris ilini yazın: «7B, 2026–2027».
- Hər uşaqdan bir cümlə toplayın və ən yaxşılarını [polaroid məktuba](/mektub) köçürün.

Bir nəfər məsul olsun. Otuz valideynin yazışmasında şəkil seçmək bir həftə çəkə bilər.

## Bir şagird edirsə

Uşağa yazdırın. Böyüyün düzəltdiyi gözəl cümlədənsə, uşağın öz sözü müəllim üçün daha dəyərlidir. Sual verin: «Müəllimin hansı dərsi yadında qalıb?» Cavab elə təbrikin özüdür.

## Nə yazmaq

- «Kəsrləri nəhayət başa düşdüm»
- «Bizə səbir etdiyiniz üçün»
- «Ən maraqlı dərs: sizinki»
- «İlk hərfi sizinlə yazdım»
- «Sinfiniz, 2026–2027»

Ad və ata adı ilə müraciət etmək adəti varsa, yazılışını dəqiq yoxlayın.

## Nədən qaçmaq

- Müəllimin sosial şəbəkədən icazəsiz götürülmüş şəkli: özünün xoşuna gəlməyə bilər.
- Qiymət barədə zarafatlar.
- Ətir və geyim: zövqü bilmirsinizsə, riskdir.

## Nə vaxt vermək

Müəllimlər günü, Yeni il, 8 Mart və tədris ilinin sonu ən çox seçilən günlərdir. Amma adi bir çərşənbə günü verilən təşəkkür çox vaxt daha güclü təsir edir.

Dizaynlar [müəllimə hədiyyə](/hediyye/muellime) səhifəsindədir.
MD,
        'faq' => [
            ['q' => 'Müəllimə şokolad hədiyyə etmək olar?', 'a' => 'Şokolad kiçik, bölüşülə bilən hədiyyədir və çox vaxt uyğun gəlir. Məktəbinizdə hədiyyə barədə qayda varsa, əvvəlcə onu soruşun.'],
            ['q' => 'Sinif şəkli qutuya yerləşir?', 'a' => 'Şəkil yeri kiçikdir, ona görə uşaqlar bir-birinə yaxın dayanmalıdır. Necə göründüyünü sifarişdən əvvəl ekranda yoxlayın.'],
            ['q' => 'Bir neçə müəllimə eyni qutu sifariş etmək olar?', 'a' => 'Olar. Dizayn eyni qala bilər, hər qutuda yalnız adı dəyişmək kifayətdir.'],
        ],
        'ru' => [
            'slug' => 'kak-vybrat-podarok-uchitelyu',
            'topic' => 'Учителю',
            'title' => 'Как выбрать подарок учителю: от класса или от одного ученика',
            'meta_title' => 'Что подарить учителю: идеи и слова | Nefis',
            'meta_description' => 'На что смотреть, выбирая подарок учителю: общий подарок от класса, подарок от одного ученика, что написать и чего лучше избегать.',
            'excerpt' => 'Главное в подарке учителю не цена, а не поставить человека в неловкое положение. Что сделать всем классом, что подарить одному и что написать.',
            'body' => <<<'MD'
## Почему скромный подарок лучше

Дорогой подарок ставит учителя в трудное положение: принять неудобно, вернуть неловко. Другим родителям тоже может стать не по себе. Небольшая, личная вещь, которой можно поделиться, такой проблемы не создаёт. Если в школе есть правило о подарках, сначала узнайте его.

## Если дарит весь класс

Лучше всего запоминается то, в чём участвовали все:

- Выберите общее фото: видны все лица, учитель в центре.
- Напишите на крышке класс и учебный год: «7Б, 2026–2027».
- Соберите по одной фразе от каждого и перенесите лучшие в [полароид-письмо](/ru/mektub).

Назначьте одного ответственного. В переписке тридцати родителей выбор фотографии может занять неделю.

## Если дарит один ученик

Пусть напишет сам ребёнок. Его собственные слова для учителя дороже красивой фразы, которую поправил взрослый. Спросите: «Какой урок тебе запомнился?» Ответ и есть поздравление.

## Что написать

- «Я наконец понял дроби»
- «Спасибо за терпение»
- «Самый интересный урок — ваш»
- «Первую букву я написал с вами»
- «Ваш класс, 2026–2027»

Если пишете имя и отчество, проверьте написание.

## Чего избегать

- Фото учителя, взятое из соцсетей без спроса: оно может ему не нравиться.
- Шуток про оценки.
- Духов и одежды: не зная вкуса, легко ошибиться.

## Когда дарить

Чаще всего выбирают День учителя, Новый год, 8 Марта и конец учебного года. Но благодарность в обычную среду нередко трогает сильнее.

Дизайны на странице [подарков учителю](/ru/podarki/uchitelyu).
MD,
            'faq' => [
                ['q' => 'Можно ли дарить учителю шоколад?', 'a' => 'Это небольшой подарок, которым можно поделиться, и чаще всего он уместен. Если в школе есть правило о подарках, сначала уточните его.'],
                ['q' => 'Поместится ли на коробку фото всего класса?', 'a' => 'Место под фото небольшое, поэтому детям лучше встать теснее. Как это выглядит, проверьте на экране до заказа.'],
                ['q' => 'Можно заказать одинаковые коробки нескольким учителям?', 'a' => 'Можно. Дизайн оставьте один, а на каждой коробке поменяйте имя.'],
            ],
        ],
        'en' => [
            'slug' => 'how-to-choose-a-teacher-gift',
            'topic' => 'For a teacher',
            'title' => 'How to choose a gift for a teacher: from a class or one pupil',
            'meta_title' => 'What to give a teacher: ideas and words | Nefis',
            'meta_description' => 'What to think about when choosing a gift for a teacher: a joint gift from the class, a gift from one pupil, what to write and what to avoid.',
            'excerpt' => 'The point of a teacher\'s gift is not its price but not putting them in an awkward spot. What to do as a class, what to give alone, and what to write.',
            'body' => <<<'MD'
## Why a modest gift is better

An expensive gift puts a teacher in a difficult position: awkward to accept, rude to return. Other parents may feel uncomfortable too. Something small, personal and easy to share does not cause that. If the school has a rule about gifts, find it out first.

## If the whole class is giving

What people remember is usually the gift everyone took part in:

- Pick a class photo with every face visible and the teacher in the middle.
- Put the class and the school year on the lid: "7B, 2026–2027".
- Collect one sentence from each child and copy the best into a [polaroid letter](/en/mektub).

Put one person in charge. In a chat of thirty parents, choosing a photo can take a week.

## If one pupil is giving

Let the child write it. Their own words mean more to a teacher than a neat sentence an adult has corrected. Ask, "Which lesson do you remember?" The answer is the message.

## What to write

- "I finally understand fractions"
- "Thank you for your patience"
- "The best lesson is yours"
- "I wrote my first letter with you"
- "Your class, 2026–2027"

Check the spelling of the teacher's name.

## What to avoid

- A photo of the teacher taken from social media without asking: they may not like it.
- Jokes about marks.
- Perfume and clothes: risky if you do not know their taste.

## When to give it

Teachers' Day, New Year, 8 March and the end of the school year are the usual days. But a thank-you on an ordinary Wednesday often means more.

The designs are on the [teacher gifts](/en/gifts/teachers-day-gift) page.
MD,
            'faq' => [
                ['q' => 'Is chocolate a suitable gift for a teacher?', 'a' => 'It is small and easy to share, so it usually is. If the school has a rule about gifts, check it first.'],
                ['q' => 'Will a whole class fit on the box?', 'a' => 'The photo window is small, so the children should stand close together. Check how it looks on screen before ordering.'],
                ['q' => 'Can several teachers get the same box?', 'a' => 'Yes. Keep one design and change only the name on each box.'],
            ],
        ],
    ],
    [
        'emoji' => '👶',
        'date' => '2027-01-02 08:00',
        'cover' => '2027-korpe.jpg',
        'designs' => ['cici-bebe', 'baby-vol'],
        'slug' => 'korpe-ucun-hediyye-ne-almaq',
        'topic' => 'Körpə',
        'title' => 'Körpə doğulanda nə hədiyyə etmək: valideyn üçün də, xatirə üçün də',
        'meta_title' => 'Yeni doğulmuş körpəyə hədiyyə: nə almaq | Nefis',
        'meta_description' => 'Körpə görməyə gedəndə nə aparmaq: faydalı hədiyyə, xatirə və ana üçün bir şey. Nə yazmaq və görüşün vaxtını necə seçmək.',
        'excerpt' => 'Körpə hədiyyəni hələ görmür, onu valideyn açır. Ona görə hədiyyəni iki nəfər üçün düşünün: biri istifadə etsin, biri saxlasın.',
        'body' => <<<'MD'
## Hədiyyə kim üçündür

Yeni doğulmuş körpəyə oyuncaq lazım deyil. Evdə isə iki yorğun insan var. Yaxşı hədiyyə üç işdən birini görür:

- **İşə yarayır:** bez, yaş salfet, növbəti ölçüdə paltar.
- **Yükü azaldır:** hazır yemək, bir saat kömək.
- **Xatirə qalır:** ad, tarix və şəkil olan bir şey.

İlk ikisi bitir, üçüncüsü qalır. Ən yaxşısı birini ilk ikidən, birini üçüncüdən seçməkdir.

## Paltar alırsınızsa

Ən kiçik ölçünü götürməyin: çoxu onu alır, körpə isə bir neçə həftəyə böyüyür. Üç-altı aylıq ölçü daha çox işə yarayır. Fəsli də hesablayın: indi alınan paltar yazda geyiləcək.

## Xatirə qutusuna nə yazmaq

Körpə üçün yazıda rəqəmlər sözdən güclüdür:

- ad;
- doğulduğu gün və saat;
- çəki və boy;
- bir cümlə: «Xoş gəldin, Əli».

Belə qutunu şokolad bitəndən sonra da saxlamaq olar: ilk bilərzik, ilk saç teli üçün.

Məlumatı özünüz təxmin etməyin. Atadan soruşun, o, bu rəqəmləri əzbər bilir.

## Hansı şəkil

Yatan körpənin yaxından çəkilmiş, gündüz işığında şəkli. Fləşdən istifadə etməyin. Valideynin icazəsi olmadan körpənin şəklini götürməyin: bəzi ailələr ilk vaxtlar şəkil paylaşmaq istəmir.

## Ana üçün

Hamı körpəyə hədiyyə gətirir, anaya isə nadir hallarda. Kiçik bir şey də yadda qalır: «Bu, körpəyə deyil, sənədir». Qidası ilə bağlı məhdudiyyəti varsa, şirniyyat aparmazdan əvvəl soruşun.

## Nə vaxt getmək

Soruşmadan getməyin və çox oturmayın. Xəstəsinizsə, görüşü təxirə salın, hədiyyəni isə göndərin.

Dizaynlar [körpəyə hədiyyə](/hediyye/korpeye) səhifəsindədir.
MD,
        'faq' => [
            ['q' => 'Körpə qutusundakı şokolad kim üçündür?', 'a' => 'Valideynlər və qonaqlar üçün. Körpə üçün qutunun özü xatirə kimi qalır.'],
            ['q' => 'Doğum saatını və çəkini yazmaq olar?', 'a' => 'Yazı yeri olan dizaynlarda olar. «Baby Vol 2»də uzun mətn üçün yer var.'],
            ['q' => 'Körpənin şəkli yoxdursa?', 'a' => 'Ulduz xəritəsi seçin: o, körpənin doğulduğu gün və saatda səmanı göstərir, şəkil tələb etmir.'],
        ],
        'ru' => [
            'slug' => 'chto-podarit-na-rozhdenie-rebenka',
            'topic' => 'Малыш',
            'title' => 'Что подарить на рождение ребёнка: и родителям, и на память',
            'meta_title' => 'Подарок новорождённому: что выбрать | Nefis',
            'meta_description' => 'Что принести, когда идёте смотреть малыша: полезный подарок, память и что-то для мамы. Что написать и когда прийти в гости.',
            'excerpt' => 'Малыш подарка ещё не видит, его открывают родители. Поэтому думайте о двоих: один подарок пусть пригодится, другой сохранят.',
            'body' => <<<'MD'
## Для кого подарок

Новорождённому игрушки не нужны. Зато дома двое уставших людей. Хороший подарок делает одно из трёх:

- **Пригождается:** подгузники, салфетки, одежда следующего размера.
- **Разгружает:** готовая еда, час помощи.
- **Остаётся на память:** вещь с именем, датой и фото.

Первые два закончатся, третий останется. Лучше всего взять что-то одно из первых двух и одно из третьего.

## Если берёте одежду

Не покупайте самый маленький размер: его берут почти все, а ребёнок вырастает за несколько недель. Размер на три-шесть месяцев пригодится больше. И учтите сезон: то, что куплено сейчас, носить будут весной.

## Что написать на памятной коробке

Для малыша цифры сильнее слов:

- имя;
- день и час рождения;
- вес и рост;
- одна фраза: «Добро пожаловать, Али».

Такую коробку можно хранить и после шоколада: для первого браслета или первой пряди волос.

Не угадывайте данные. Спросите папу, он знает эти цифры наизусть.

## Какое фото

Спящий малыш крупным планом при дневном свете, без вспышки. Не берите фото ребёнка без разрешения родителей: некоторые семьи в первое время не хотят, чтобы снимки расходились.

## Для мамы

Все приносят подарки малышу, а маме редко. Запомнится даже мелочь: «Это не ребёнку, а тебе». Если у неё есть ограничения в еде, спросите, прежде чем нести сладкое.

## Когда приходить

Не приходите без звонка и не засиживайтесь. Если болеете, перенесите встречу, а подарок отправьте.

Дизайны на странице [подарков на рождение](/ru/podarki/na-rozhdenie).
MD,
            'faq' => [
                ['q' => 'Для кого шоколад в детской коробке?', 'a' => 'Для родителей и гостей. Малышу остаётся сама коробка, на память.'],
                ['q' => 'Можно написать час рождения и вес?', 'a' => 'Да, в дизайнах, где есть место для текста. В «Baby Vol 2» его много.'],
                ['q' => 'А если фото малыша нет?', 'a' => 'Выберите карту звёзд: на ней небо в день и час рождения, и фотография не нужна.'],
            ],
        ],
        'en' => [
            'slug' => 'what-to-give-for-a-new-baby',
            'topic' => 'New baby',
            'title' => 'What to give when a baby is born: useful now, kept for later',
            'meta_title' => 'New baby gift: what to choose | Nefis',
            'meta_description' => 'What to bring when visiting a newborn: something useful, a keepsake and something for the mother. What to write and when to visit.',
            'excerpt' => 'The baby cannot see the present yet; the parents open it. So think of two people: one gift to use, one to keep.',
            'body' => <<<'MD'
## Who the gift is for

A newborn does not need toys. At home, though, there are two tired people. A good gift does one of three things:

- **Gets used:** nappies, wipes, clothes in the next size.
- **Takes a load off:** a cooked meal, an hour of help.
- **Stays as a memory:** something with the name, the date and a photo.

The first two run out and the third stays. Best is one from the first two and one from the third.

## If you buy clothes

Skip the smallest size: nearly everyone buys it, and a baby outgrows it in weeks. Three to six months is more useful. Think of the season too: what you buy now will be worn in spring.

## What to write on a keepsake box

For a baby, numbers are stronger than words:

- the name;
- the day and hour of birth;
- weight and height;
- one line: "Welcome, Ali".

A box like that can be kept after the chocolate is gone, for a first bracelet or a first lock of hair.

Do not guess the details. Ask the father; he knows those numbers by heart.

## Which photo

A close-up of the sleeping baby in daylight, without flash. Never take the photo without the parents' permission: some families prefer not to share pictures at first.

## For the mother

Everyone brings something for the baby and rarely for her. Even a small thing is remembered: "This is not for the baby, it is for you." If she has any food restrictions, ask before bringing sweets.

## When to visit

Do not come unannounced, and do not stay long. If you are ill, postpone the visit and send the gift.

The designs are on the [new baby gifts](/en/gifts/new-baby-gift) page.
MD,
            'faq' => [
                ['q' => 'Who is the chocolate in a baby box for?', 'a' => 'The parents and their guests. The box itself stays with the baby as a keepsake.'],
                ['q' => 'Can I write the hour of birth and the weight?', 'a' => 'Yes, on designs with room for text. "Baby Vol 2" has plenty.'],
                ['q' => 'What if there is no photo of the baby?', 'a' => 'Choose a star map: it shows the sky on the day and hour of birth and needs no photo.'],
            ],
        ],
    ],
    [
        'emoji' => '💎',
        'date' => '2027-01-02 07:00',
        'cover' => '2027-teklif.jpg',
        'designs' => ['teklif'],
        'slug' => 'evlilik-teklifi-nece-edilir',
        'topic' => 'Evlilik təklifi',
        'title' => 'Evlilik təklifi necə edilir: sadə plan və sözlər',
        'meta_title' => 'Evlilik təklifi: fikirlər, sözlər və plan | Nefis',
        'meta_description' => 'Evlilik təklifi üçün sadə plan: yer, vaxt, nə demək və şokolad qutusu ilə sürpriz necə qurulur. Sakit və zarafatlı variantlar.',
        'excerpt' => 'Təklif üçün vertolyot lazım deyil. Lazım olan yer, bir cümlə və əlinizin titrəyəcəyini bilməkdir. Addım-addım sadə plan.',
        'body' => <<<'MD'
## Əvvəl onu düşünün, səhnəni yox

Ən çox edilən səhv filmdəki səhnəni təkrarlamaqdır. Özünüzdən soruşun: o, hamının baxmağını sevir, yoxsa utanır? Utanan adam üçün dolu restoranda alqış sürpriz yox, sınaqdır. Belə halda ev, park və ya ilk görüş yeriniz daha yaxşıdır.

## Sadə plan

1. **Yer.** İkiniz üçün mənası olan yer seçin. Gözəl mənzərə məcburi deyil.
2. **Vaxt.** Tələsməli olmadığınız bir axşam. İş günündən sonra yorğun saat yox.
3. **Bir köməkçi.** Şəkil çəkəcək və ya üzüyü saxlayacaq bir nəfər kifayətdir. Sirri nə qədər az adam bilsə, o qədər yaxşıdır.
4. **Üzük.** Ölçüsünü əvvəlcədən öyrənin və çıxmazdan əvvəl cibinizi bir daha yoxlayın.

## Nə demək

Uzun nitq əzbərləməyin, həyəcandan unudacaqsınız. Üç hissə kifayətdir: bir xatirə, bir səbəb, bir sual.

«O yağışlı gün çətirini mənə vermişdin. O vaxtdan bilirəm ki, yanımda sən olmalısan. Mənimlə evlənərsən?»

Sualı mütləq ucadan deyin. Üzüyü göstərib susmaq olmur.

## Qutu ilə necə etmək olar

Şokolad qutusu sualı sizin yerinizə verməsin, ona yol açsın:

- Qutunu adi hədiyyə kimi verin. Qapaqda ikinizin gəlin və bəy kimi karikaturası var, o, bir neçə saniyə baxıb başa düşəcək.
- O, başını qaldıranda siz artıq üzüklə dayanmış olun.

Bizdə bunun üçün üç zarafatlı dizayn var: klassik cütlük, torla bəyi tutan gəlin və ayağında zəncir olan bəy. İki şəkil yükləyirsiniz, üzlər personajların yerinə düşür. Zarafat ona uyğun deyilsə, ulduz xəritəsi seçin: tanış olduğunuz gecənin səması.

## Cavab dərhal gəlməsə

Ağlamaq, gülmək və ya bir dəqiqə susmaq normaldır. Tələsdirməyin. Əvvəllər evlilik barədə heç danışmamısınızsa, təklifdən qabaq bu söhbəti etmək daha düzgündür: sürpriz vaxt və yer olmalıdır, fikir yox.

Başqa fikirlər [sevgiliyə hədiyyə](/hediyye/sevgiliye) səhifəsindədir.
MD,
        'faq' => [
            ['q' => 'Təklif dizaynı üçün hansı şəkillər lazımdır?', 'a' => 'İki ayrı şəkil: biri sizin, biri onun. Hər ikisində üz düz kameraya baxsın və işıqlı olsun.'],
            ['q' => 'Üzüyü qutunun içinə qoymaq olar?', 'a' => 'Üzüyü özünüzdə saxlayın. Qutu yolda və ya masada qala bilər, üzük isə cibinizdə daha etibarlıdır.'],
            ['q' => 'Nişan üçün də şokolad hazırlayırsınız?', 'a' => 'Bəli, nişan və toy xonçası üçün ayrıca kiçik şokoladlar var, onlar xonça səhifəsindədir.'],
        ],
        'ru' => [
            'slug' => 'kak-sdelat-predlozhenie',
            'topic' => 'Предложение',
            'title' => 'Как сделать предложение: простой план и слова',
            'meta_title' => 'Как сделать предложение: идеи, слова и план | Nefis',
            'meta_description' => 'Простой план предложения руки и сердца: место, время, что сказать и как устроить сюрприз с коробкой шоколада. Спокойный и шуточный варианты.',
            'excerpt' => 'Для предложения не нужен вертолёт. Нужны место, одна фраза и готовность к тому, что руки будут дрожать. Простой план по шагам.',
            'body' => <<<'MD'
## Сначала думайте о ней, а не о сцене

Самая частая ошибка — повторить сцену из фильма. Спросите себя: этот человек любит внимание или стесняется? Для стеснительного аплодисменты в полном ресторане не сюрприз, а испытание. Тогда лучше дом, парк или место первой встречи.

## Простой план

1. **Место.** Выберите то, что значит что-то для вас двоих. Красивый вид не обязателен.
2. **Время.** Вечер, когда никуда не надо спешить, а не усталый час после работы.
3. **Один помощник.** Достаточно человека, который снимет момент или подержит кольцо. Чем меньше людей знают, тем лучше.
4. **Кольцо.** Узнайте размер заранее и перед выходом ещё раз проверьте карман.

## Что сказать

Не учите длинную речь: от волнения забудете. Хватит трёх частей: воспоминание, причина, вопрос.

«В тот дождливый день ты отдала мне свой зонт. С тех пор я знаю, что рядом должна быть ты. Ты выйдешь за меня?»

Вопрос обязательно произнесите вслух. Показать кольцо и промолчать не получится.

## Как сделать это с коробкой

Пусть коробка не задаёт вопрос за вас, а подводит к нему:

- Отдайте её как обычный подарок. На крышке карикатура: вы двое, жених и невеста. Несколько секунд, и всё станет понятно.
- Когда она поднимет глаза, вы уже стоите с кольцом.

Для этого у нас три шуточных дизайна: классическая пара, невеста, поймавшая жениха сетью, и жених с цепью на ноге. Вы загружаете два фото, и лица встают на место персонажей. Если шутка не подходит, выберите карту звёзд: небо той ночи, когда вы познакомились.

## Если ответ звучит не сразу

Плакать, смеяться или минуту молчать нормально. Не торопите. А если вы никогда не говорили о браке, лучше сначала поговорить: сюрпризом должны быть время и место, а не сама мысль.

Другие идеи на странице [подарков девушке](/ru/podarki/devushke).
MD,
            'faq' => [
                ['q' => 'Какие фото нужны для дизайна «Təklif»?', 'a' => 'Два отдельных: ваше и её. На обоих лицо смотрит прямо в камеру и хорошо освещено.'],
                ['q' => 'Можно положить кольцо в коробку?', 'a' => 'Лучше держите его при себе. Коробка может остаться на столе или в дороге, а в кармане кольцо надёжнее.'],
                ['q' => 'Делаете ли вы шоколад для помолвки?', 'a' => 'Да, для хончи на помолвку и свадьбу есть отдельные маленькие шоколадки, они на странице хончи.'],
            ],
        ],
        'en' => [
            'slug' => 'how-to-propose-marriage',
            'topic' => 'Proposal',
            'title' => 'How to propose: a simple plan and the words',
            'meta_title' => 'How to propose: ideas, words and a plan | Nefis',
            'meta_description' => 'A simple plan for a marriage proposal: the place, the time, what to say and how to set up a surprise with a chocolate box. Calm and funny versions.',
            'excerpt' => 'You do not need a helicopter to propose. You need a place, one sentence, and to know that your hands will shake. A simple plan, step by step.',
            'body' => <<<'MD'
## Think about the person first, not the scene

The commonest mistake is copying a scene from a film. Ask yourself: do they enjoy attention, or does it embarrass them? For a shy person, applause in a full restaurant is not a surprise but a test. Home, a park or the place you first met is better then.

## A simple plan

1. **Place.** Choose somewhere that means something to the two of you. A beautiful view is optional.
2. **Time.** An evening with nowhere to rush to, not a tired hour after work.
3. **One helper.** One person to take the photo or hold the ring is enough. The fewer people who know, the better.
4. **Ring.** Find out the size in advance, and check your pocket once more before leaving.

## What to say

Do not memorise a speech; nerves will take it away. Three parts are enough: a memory, a reason, a question.

"That rainy day you gave me your umbrella. Since then I have known it should be you beside me. Will you marry me?"

Say the question out loud. Showing the ring in silence does not count.

## Doing it with a box

Let the box lead up to the question rather than ask it for you:

- Hand it over like an ordinary gift. On the lid the two of you are drawn as bride and groom. A few seconds, and it becomes clear.
- When they look up, you are already standing there with the ring.

We have three light-hearted designs for this: a classic couple, a bride who has caught the groom in a net, and a groom with a chain on his ankle. You upload two photos and the faces take the characters' places. If a joke is not right for them, choose a star map: the sky of the night you met.

## If the answer does not come at once

Crying, laughing or a minute of silence are all normal. Do not rush it. And if you have never talked about marriage, talk first: the time and place should be the surprise, not the idea.

More ideas are on the [romantic gifts](/en/gifts/romantic-gift) page.
MD,
            'faq' => [
                ['q' => 'Which photos does the proposal design need?', 'a' => 'Two separate ones, yours and theirs. In both the face should look straight at the camera in good light.'],
                ['q' => 'Can the ring go inside the box?', 'a' => 'Keep the ring with you. A box can be left on a table or on the way; a pocket is safer.'],
                ['q' => 'Do you make chocolates for engagements too?', 'a' => 'Yes, there are separate small chocolates for engagement and wedding trays on the khoncha page.'],
            ],
        ],
    ],
    [
        'emoji' => '🍫',
        'date' => '2027-01-02 06:00',
        'cover' => '2027-kinder-milka.jpg',
        'designs' => ['kinder-vol', 'milka', 'alpen-gold', 'alyonka-origin'],
        'slug' => 'kinder-milka-alyonka-hansi-qutu',
        'topic' => 'Şokolad',
        'title' => 'Kinder, Milka, yoxsa Alyonka: kimə hansı qutu yaraşır',
        'meta_title' => 'Kinder, Milka, Alyonka qutusu: hansını seçmək | Nefis',
        'meta_description' => 'Kinder, Milka, Alpen Gold və Alyonka üslubunda şəkilli qutular: fərqləri nədir, kimə hansı yaraşır və şəkil necə seçilir.',
        'excerpt' => 'Dörd tanış qablaşdırma, dörd fərqli əhval. Hansının kimə yaraşdığını və hər birinə hansı şəklin düşdüyünü yazdıq.',
        'body' => <<<'MD'
## Qablaşdırma niyə bu qədər tanışdır

Hamı bu rəngləri uşaqlıqdan tanıyır. Ona görə zarafat izahsız işləyir: adam tanış qablaşdırmanı görür, bir saniyə sonra isə üstündə öz üzünü tanıyır. Bunlar həmin üslubda hazırladığımız şəkilli qutulardır, istehsalçıların öz məhsulu deyil.

## Kinder üslubu: uşaqlar və uşaq qalanlar

Açıq, şən, sadə. «Kinder Vol 1»də şəkil paketin üstündədir, «Kinder Vol 2»də isə şəklin altında bir neçə sətir yazı yeri var.

- **Kimə:** uşağa, bacıya, qardaşa, hələ də uşaq kimi sevinən dosta.
- **Şəkil:** gülən üz, işıqlı fon.

## Milka üslubu: cütlüklər

Bənövşəyi fon və Alp dağları. Burada birgə şəkil yaxşı işləyir.

- **Kimə:** sevgiliyə, rəfiqəyə, səyahəti sevənə.
- **Şəkil:** iki nəfər, mümkünsə açıq havada.

## Alpen Gold üslubu: dostlar

Daha enerjili, zarafata yaxın.

- **Kimə:** dosta, həmkara, qardaşa.
- **Şəkil:** gülməli, amma üzü aydın görünən kadr.

## Alyonka üslubu: bir üz, böyük portret

Ən teatral variant: üz kəlağayın içinə düşür. Kişi üzü ilə xüsusilə gülməli alınır, nənə üçün isə toxunan. Azərbaycan naxışlı variantı da var.

- **Kimə:** anaya, nənəyə, zarafatı başa düşən istənilən adama.
- **Şəkil:** bir nəfər, düz kameraya baxır, alnı açıqdır, eynəksiz.

Bu dizayn haqqında ayrıca [Alyonka səhifəsi](/hediyye/alyonka-sokolad) var.

## İçindəki şokolad ayrıca seçilir

Qapağın üslubu ilə içindəki şokolad eyni olmaya bilər: qutunu düzəldərkən plitkanı özünüz seçirsiniz. Alanın hansını sevdiyini bilirsinizsə, onu götürün.

Qalan dizaynlar [kataloqdadır](/dizaynlar).
MD,
        'faq' => [
            ['q' => 'Bunlar orijinal Kinder və ya Milka qutusudur?', 'a' => 'Yox. Bunlar həmin üslubda hazırlanmış, şəkliniz çap olunan qutulardır. İçindəki şokoladı ayrıca seçirsiniz.'],
            ['q' => 'Alyonka qutusuna hansı şəkil düşür?', 'a' => 'Bir nəfərin düz kameraya baxdığı, üzü işıqlı olan şəkil. Birgə şəkil bu dizayna uyğun deyil.'],
            ['q' => 'Qutuda yazı yazmaq olar?', 'a' => 'Dizayndan asılıdır. «Kinder Vol 2»də bir neçə sətir yer var. Dizaynı açanda yazı sahələrini görürsünüz.'],
        ],
        'ru' => [
            'slug' => 'kinder-milka-ili-alenka',
            'topic' => 'Шоколад',
            'title' => 'Kinder, Milka или «Алёнка»: кому какая коробка подойдёт',
            'meta_title' => 'Коробка Kinder, Milka, «Алёнка»: что выбрать | Nefis',
            'meta_description' => 'Коробки с фото в стиле Kinder, Milka, Alpen Gold и «Алёнки»: чем отличаются, кому какая подойдёт и какое фото выбрать.',
            'excerpt' => 'Четыре знакомые обёртки, четыре разных настроения. Рассказываем, какая кому подходит и какое фото нужно для каждой.',
            'body' => <<<'MD'
## Почему обёртка так узнаётся

Эти цвета все помнят с детства, поэтому шутку не нужно объяснять: человек видит знакомую обёртку, а через секунду узнаёт на ней себя. Это коробки с фото, которые мы делаем в таком стиле, а не продукция самих производителей.

## В стиле Kinder: детям и тем, кто ими остался

Светлая, весёлая, простая. В «Kinder Vol 1» фото прямо на упаковке, а в «Kinder Vol 2» под фото есть несколько строк для текста.

- **Кому:** ребёнку, сестре, брату, другу, который до сих пор радуется как ребёнок.
- **Фото:** улыбка, светлый фон.

## В стиле Milka: парам

Фиолетовый фон и Альпы. Здесь хорошо смотрится общий снимок.

- **Кому:** любимому человеку, подруге, тому, кто любит путешествия.
- **Фото:** двое, лучше на улице.

## В стиле Alpen Gold: друзьям

Энергичнее и ближе к шутке.

- **Кому:** другу, коллеге, брату.
- **Фото:** смешной кадр, но лицо видно чётко.

## В стиле «Алёнки»: одно лицо, большой портрет

Самый театральный вариант: лицо оказывается внутри платка. С мужским лицом выходит особенно смешно, а для бабушки трогательно. Есть и вариант с азербайджанскими узорами.

- **Кому:** маме, бабушке, любому, кто понимает шутки.
- **Фото:** один человек, смотрит прямо в камеру, лоб открыт, без очков.

Об этом дизайне есть отдельная [страница «Алёнки»](/ru/podarki/shokolad-alyonka).

## Шоколад внутри выбирается отдельно

Стиль крышки и шоколад внутри могут не совпадать: плитку вы выбираете сами, когда собираете коробку. Если знаете, какой шоколад человек любит, берите его.

Остальные дизайны в [каталоге](/ru/dizaynlar).
MD,
            'faq' => [
                ['q' => 'Это оригинальные коробки Kinder или Milka?', 'a' => 'Нет. Это коробки в похожем стиле, на которых печатается ваше фото. Шоколад внутри вы выбираете отдельно.'],
                ['q' => 'Какое фото подойдёт для «Алёнки»?', 'a' => 'Один человек смотрит прямо в камеру, лицо хорошо освещено. Общее фото для этого дизайна не подходит.'],
                ['q' => 'Можно ли написать текст?', 'a' => 'Зависит от дизайна. В «Kinder Vol 2» есть несколько строк. Поля для текста видны, когда открываете дизайн.'],
            ],
        ],
        'en' => [
            'slug' => 'kinder-milka-or-alyonka-box',
            'topic' => 'Chocolate',
            'title' => 'Kinder, Milka or Alyonka: which box suits whom',
            'meta_title' => 'Kinder, Milka or Alyonka style box: which to pick | Nefis',
            'meta_description' => 'Photo boxes in the style of Kinder, Milka, Alpen Gold and Alyonka: how they differ, who each one suits and which photo to use.',
            'excerpt' => 'Four familiar wrappers, four different moods. Which one suits whom, and the photo each of them needs.',
            'body' => <<<'MD'
## Why the wrapper is so familiar

Everyone here knows these colours from childhood, so the joke needs no explaining: you see a familiar wrapper and a second later recognise yourself on it. These are photo boxes we make in that style, not the manufacturers' own products.

## Kinder style: children, and those who stayed children

Light, cheerful, simple. On "Kinder Vol 1" the photo is on the pack itself; "Kinder Vol 2" has a few lines for text under it.

- **For:** a child, a sister, a brother, a friend who still gets excited like one.
- **Photo:** a smile, a light background.

## Milka style: couples

A purple background and the Alps. A photo of two works well here.

- **For:** a partner, a close friend, someone who loves travelling.
- **Photo:** two people, outdoors if possible.

## Alpen Gold style: friends

Livelier and closer to a joke.

- **For:** a friend, a colleague, a brother.
- **Photo:** a funny frame, but with a clear face.

## Alyonka style: one face, a big portrait

The most theatrical one: the face sits inside the headscarf of a famous Soviet-era wrapper. With a man's face it is especially funny; for a grandmother it is touching. There is also a version with Azerbaijani patterns.

- **For:** a mother, a grandmother, anyone who gets the joke.
- **Photo:** one person looking straight at the camera, forehead clear, no glasses.

There is a separate [Alyonka page](/en/gifts/alyonka-chocolate) about this design.

## The chocolate inside is chosen separately

The style of the lid and the chocolate inside need not match: you choose the bar yourself when making the box. If you know which one they like, take that.

The other designs are in the [catalogue](/en/dizaynlar).
MD,
            'faq' => [
                ['q' => 'Are these original Kinder or Milka boxes?', 'a' => 'No. They are boxes in a similar style with your photo printed on them. You choose the chocolate inside separately.'],
                ['q' => 'Which photo suits the Alyonka box?', 'a' => 'One person looking straight at the camera with a well-lit face. A group photo does not suit this design.'],
                ['q' => 'Can I add text?', 'a' => 'It depends on the design. "Kinder Vol 2" has a few lines. You see the text fields when you open a design.'],
            ],
        ],
    ],
    [
        'emoji' => '🍬',
        'date' => '2027-01-02 05:00',
        'cover' => '2027-mini.jpg',
        'designs' => ['mini-pehrize', 'mini-sevgi', 'mini-telefonu'],
        'slug' => 'kicik-hediyye-fikirleri',
        'topic' => 'Kiçik hədiyyə',
        'title' => 'Kiçik hədiyyə fikirləri: səbəbsiz də vermək olar',
        'meta_title' => 'Kiçik hədiyyə fikirləri: ucuz və yadda qalan | Nefis',
        'meta_description' => 'Kiçik hədiyyə nə vaxt böyükdən yaxşı işləyir: təşəkkür, barışmaq, həmkara sürpriz. Fikirlər və hazır yazılı mini şokoladlar.',
        'excerpt' => 'Böyük hədiyyə bayram gözləyir, kiçik hədiyyə isə yox. Nə vaxt və kimə vermək olar, dəyəri nədədir.',
        'body' => <<<'MD'
## Kiçik hədiyyə niyə işləyir

Bahalı hədiyyə cavab gözləyir: qarşı tərəf düşünür ki, indi nə qaytarsın. Kiçik hədiyyə heç nə tələb etmir. Ona görə rahat verilir, rahat alınır və çox vaxt daha uzun yadda qalır, çünki gözlənilmir.

## Səbəb axtarırsınızsa

- **Təşəkkür:** növbənizi götürən həmkara, paketinizi saxlayan qonşuya.
- **Barışmaq:** söhbətə başlamaq çətin olanda.
- **Dəstək:** imtahandan, müsahibədən, həkimdən əvvəl.
- **Heç bir səbəb:** çərşənbə günüdür, bu kifayətdir.

## Necə vermək

Kiçik hədiyyədə əsas şey təqdimatdır. Əldən-ələ verməyin, tapılsın:

- klaviaturanın üstünə;
- palto cibinə;
- soyuducuya, «yalnız sənə» qeydi ilə;
- nahar qabının yanına.

## Hazır yazı nə vaxt yaxşıdır

Söz düşünməyə vaxt yoxdursa, yazısı hazır olan şokolad götürün. [Mini box](/mini-box) şokoladlarında şəkil və yazı artıq var, heç nə yükləmək lazım deyil. Məsələn:

- «Pəhrizə sabah başlayarsan»: daim pəhriz barədə danışan rəfiqəyə;
- «Sevgi lotereyası: uduşun mənəm!»: sevgiliyə;
- «Telefonu qoy, görüşək»: çoxdan görmədiyiniz dosta.

Zarafatı adama görə seçin. Çəkisi barədə həssas olan birinə pəhriz zarafatı vermək yaxşı fikir deyil.

## Bir neçə nəfərə lazımdırsa

Ofis, sinif və ya qonaqlar üçün hərəyə fərqli yazı seçmək eyni qutuları paylamaqdan maraqlıdır: hamı bir-birindən «səndə nə yazılıb?» soruşur. Söhbət öz-özünə başlayır.

## Böyük hədiyyənin yanında

Kiçik şokolad əsas hədiyyəyə əlavə kimi də yaxşıdır: kitabın üstündə, gülün yanında, pul zərfinin içində.
MD,
        'faq' => [
            ['q' => 'Mini şokoladı bir ədəd sifariş etmək olar?', 'a' => 'Bəli, bir ədəddən sifariş olunur.'],
            ['q' => 'Mini şokolada öz şəklimi qoya bilərəm?', 'a' => 'Mini box dizaynlarında şəkil və yazı hazırdır. Öz şəkliniz üçün kataloqdakı dizaynlardan birini seçin.'],
            ['q' => 'Həmkara kiçik hədiyyə vermək uyğundur?', 'a' => 'Bəli, əgər yazı neytraldırsa. Sevgi və xarici görünüş barədə zarafatları iş yerinə saxlamayın.'],
        ],
        'ru' => [
            'slug' => 'idei-malenkih-podarkov',
            'topic' => 'Маленький подарок',
            'title' => 'Идеи маленьких подарков: можно и без повода',
            'meta_title' => 'Маленькие подарки: недорого и запоминается | Nefis',
            'meta_description' => 'Когда маленький подарок работает лучше большого: сказать спасибо, помириться, удивить коллегу. Идеи и мини-шоколадки с готовой надписью.',
            'excerpt' => 'Большой подарок ждёт праздника, а маленький нет. Когда и кому его дарить и в чём его ценность.',
            'body' => <<<'MD'
## Почему маленький подарок работает

Дорогой подарок ждёт ответа: человек думает, что подарить взамен. Маленький ничего не требует. Его легко дарить, легко принять, и часто он запоминается дольше, потому что его не ждали.

## Если ищете повод

- **Спасибо:** коллеге, который взял вашу смену, соседу, который забрал посылку.
- **Помириться:** когда трудно начать разговор.
- **Поддержать:** перед экзаменом, собеседованием, визитом к врачу.
- **Без повода:** сегодня среда, этого достаточно.

## Как подарить

В маленьком подарке главное подача. Не отдавайте из рук в руки, пусть его найдут:

- на клавиатуре;
- в кармане пальто;
- в холодильнике, с запиской «только для тебя»;
- рядом с контейнером для обеда.

## Когда хороша готовая надпись

Если придумывать слова некогда, возьмите шоколадку, где они уже есть. На шоколадках [mini box](/ru/mini-box) рисунок и надпись готовы, загружать ничего не нужно. Надписи на азербайджанском, например:

- «Pəhrizə sabah başlayarsan» («На диету сядешь завтра») — подруге, которая всё время говорит о диете;
- «Sevgi lotereyası: uduşun mənəm!» («Лотерея любви: твой выигрыш — я!») — любимому человеку;
- «Telefonu qoy, görüşək» («Положи телефон, встретимся») — другу, которого давно не видели.

Подбирайте шутку под человека. Тому, кто переживает из-за веса, шутка про диету ни к чему.

## Если нужно на несколько человек

Для офиса, класса или гостей интереснее взять разные надписи, чем раздать одинаковые: все начинают спрашивать друг друга «а у тебя что написано?». Разговор завязывается сам.

## Вместе с большим подарком

Маленькая шоколадка хороша и как дополнение: на книге, рядом с цветами, в конверте с деньгами.
MD,
            'faq' => [
                ['q' => 'Можно заказать одну мини-шоколадку?', 'a' => 'Да, заказ от одной штуки.'],
                ['q' => 'Можно поставить на мини-шоколадку своё фото?', 'a' => 'В дизайнах mini box рисунок и надпись готовые. Для своего фото выберите дизайн из каталога.'],
                ['q' => 'Уместен ли маленький подарок коллеге?', 'a' => 'Да, если надпись нейтральная. Шутки про любовь и внешность лучше не приносить на работу.'],
            ],
        ],
        'en' => [
            'slug' => 'small-gift-ideas',
            'topic' => 'Small gifts',
            'title' => 'Small gift ideas: no occasion needed',
            'meta_title' => 'Small gift ideas that people remember | Nefis',
            'meta_description' => 'When a small gift works better than a big one: saying thanks, making up, surprising a colleague. Ideas, and mini chocolates with ready-made lines.',
            'excerpt' => 'A big gift waits for a holiday; a small one does not. When to give it, to whom, and why it is worth it.',
            'body' => <<<'MD'
## Why a small gift works

An expensive gift expects an answer: the other person starts wondering what to give back. A small one asks for nothing. It is easy to give, easy to take, and often remembered longer because nobody expected it.

## If you are looking for a reason

- **Thanks:** to the colleague who took your shift, the neighbour who kept your parcel.
- **Making up:** when it is hard to start talking.
- **Support:** before an exam, an interview, a doctor's appointment.
- **No reason:** it is Wednesday, and that is enough.

## How to give it

With a small gift, the delivery is everything. Do not hand it over; let it be found:

- on a keyboard;
- in a coat pocket;
- in the fridge, with a note saying "only for you";
- next to a lunch box.

## When a ready-made line helps

If there is no time to think of words, take a chocolate that already has them. [Mini box](/en/mini-box) chocolates come with the picture and the line, with nothing to upload. The lines are in Azerbaijani, for example:

- "Pəhrizə sabah başlayarsan" (You can start the diet tomorrow), for a friend who is always talking about one;
- "Sevgi lotereyası: uduşun mənəm!" (Love lottery: your prize is me!), for a partner;
- "Telefonu qoy, görüşək" (Put the phone down, let's meet), for a friend you have not seen in ages.

Match the joke to the person. Someone sensitive about their weight does not need a diet joke.

## If you need several

For an office, a class or guests, different lines are more fun than identical ones: everyone starts asking "what does yours say?" and the conversation starts itself.

## Alongside a bigger gift

A small chocolate also works as an extra: on top of a book, beside flowers, inside an envelope of money.
MD,
            'faq' => [
                ['q' => 'Can I order a single mini chocolate?', 'a' => 'Yes, orders start from one.'],
                ['q' => 'Can I put my own photo on a mini chocolate?', 'a' => 'Mini box designs come with a ready picture and line. For your own photo, choose a design from the catalogue.'],
                ['q' => 'Is a small gift suitable for a colleague?', 'a' => 'Yes, if the line is neutral. Keep jokes about love and looks away from work.'],
            ],
        ],
    ],
    [
        'emoji' => '🎁',
        'date' => '2027-01-02 04:00',
        'cover' => '2027-qablasdirma.jpg',
        'designs' => ['kinder-vol-1', 'milka'],
        'slug' => 'hediyye-qablasdirmasi-nece-secilir',
        'topic' => 'Qablaşdırma',
        'title' => 'Hədiyyə qablaşdırması: kağız və lent necə seçilir',
        'meta_title' => 'Hədiyyə qablaşdırması: kağız və lent seçimi | Nefis',
        'meta_description' => 'Hədiyyəni necə bükmək: münasibətə görə rəng, atlas və kəndir lent, evdə bükmək üçün addımlar və ən çox rast gəlinən səhvlər.',
        'excerpt' => 'Hədiyyənin ilk təəssüratı içindəki deyil, kağızdır. Münasibətə görə rəng, lent seçimi və evdə bükəndə edilən səhvlər.',
        'body' => <<<'MD'
## Qablaşdırma nə iş görür

Açılana qədər keçən o yarım dəqiqə də hədiyyənin bir hissəsidir. Bükülmüş qutu sürprizi saxlayır: şəkilli qapaq dərhal görünmür, əvvəlcə lent açılır, sonra kağız. Uşaqlar üçün isə kağızı cırmaq bəzən içindəkindən maraqlıdır.

## Rəngi münasibətə görə seçin

- **Ad günü:** parlaq naxış, açıq rənglər.
- **Sevgili üçün:** qırmızı, çəhrayı, bənövşəyi.
- **Yeni il:** yaşıl, qırmızı, tünd göy.
- **Kişi üçün:** kraft kağız və ya tünd rəng, az naxış.
- **Nişan və toy:** açıq ton, sakit lent.

Şübhəniz varsa, sadə qayda işləyir: kağız naxışlıdırsa, lent birrəngli olsun; kağız sadədirsə, lent rəngli ola bilər.

## Atlas, yoxsa kəndir

Atlas lent parlayır və bayram ab-havası yaradır, ona görə ad günü, sevgi və Yeni il üçün uyğundur. Kəndir ip daha sadə və təbii görünür, kraft kağızla yaxşı uyuşur. Rəsmi hədiyyədə atlas, dostlar arasında kəndir adətən düz seçimdir.

## Evdə bükürsünüzsə

1. Qutunu kağızın ortasına üzüaşağı qoyun.
2. Kağız qutunu tam dolayıb iki-üç santimetr üst-üstə düşməlidir. Artığını kəsin.
3. Uzun tərəfi çəkib yapışdırın, sonra yan tərəfləri üçbucaq kimi qatlayın.
4. Lenti altdan keçirin, üstdə bağlayın.

Ən çox edilən səhv kağızı «ehtiyatla» çox götürməkdir: yanlarda qalın qat yığılır və qutu əyri görünür.

## Nədən qaçmaq

- Yapışqan lentin üzdə görünməsi.
- Qiymət etiketinin unudulması.
- Alana açmaq üçün qayçı lazım olan düyün.

Bizdə qutunu seçdiyiniz kağıza büküb lentlə bağlayırıq. Naxışlara [qablaşdırma səhifəsində](/qablasdirma) hər tərəfdən baxmaq olar.
MD,
        'faq' => [
            ['q' => 'Qablaşdırma sifarişə daxildir?', 'a' => 'Ayrıca seçilir: dizaynı düzəldərkən şokoladdan sonra kağızı seçirsiniz. Hər naxışın qiyməti qablaşdırma səhifəsində yazılıb.'],
            ['q' => 'Kağızın altından şəkil görünür?', 'a' => 'Yox, qapaq kağızın altında qalır. Məqsəd də budur: şəkil açılanda görünür.'],
            ['q' => 'Kişi üçün hansı kağız yaraşır?', 'a' => 'Kraft kağız kəndir iplə və ya tünd, az naxışlı kağız.'],
        ],
        'ru' => [
            'slug' => 'kak-vybrat-podarochnuyu-upakovku',
            'topic' => 'Упаковка',
            'title' => 'Подарочная упаковка: как выбрать бумагу и ленту',
            'meta_title' => 'Подарочная упаковка: выбираем бумагу и ленту | Nefis',
            'meta_description' => 'Как упаковать подарок: цвет под повод, атласная лента или бечёвка, шаги для упаковки дома и самые частые ошибки.',
            'excerpt' => 'Первое впечатление от подарка создаёт не содержимое, а бумага. Цвет под повод, выбор ленты и ошибки, которые делают дома.',
            'body' => <<<'MD'
## Что делает упаковка

Полминуты до открытия тоже часть подарка. Завёрнутая коробка бережёт сюрприз: крышку с фото видно не сразу, сначала развязывают ленту, потом снимают бумагу. А детям рвать бумагу иногда интереснее, чем узнать, что внутри.

## Цвет под повод

- **День рождения:** яркий рисунок, светлые цвета.
- **Любимому человеку:** красный, розовый, фиолетовый.
- **Новый год:** зелёный, красный, тёмно-синий.
- **Мужчине:** крафт или тёмный цвет, минимум рисунка.
- **Помолвка и свадьба:** светлый тон, спокойная лента.

Если сомневаетесь, работает простое правило: к бумаге с рисунком берите однотонную ленту, к простой бумаге — цветную.

## Атлас или бечёвка

Атласная лента блестит и создаёт праздник, поэтому подходит для дня рождения, любви и Нового года. Бечёвка проще и естественнее, хорошо сочетается с крафтом. Для официального подарка обычно верен атлас, для друзей бечёвка.

## Если заворачиваете дома

1. Положите коробку лицом вниз на середину бумаги.
2. Бумага должна обернуть её целиком и зайти внахлёст на два-три сантиметра. Лишнее отрежьте.
3. Натяните длинную сторону и приклейте, потом сложите бока треугольниками.
4. Проведите ленту снизу и завяжите сверху.

Самая частая ошибка — взять бумаги «с запасом»: по бокам собираются толстые складки, и коробка выглядит кривой.

## Чего избегать

- Скотча на лицевой стороне.
- Забытого ценника.
- Узла, для которого нужны ножницы.

Мы заворачиваем коробку в выбранную вами бумагу и завязываем лентой. Рисунки можно рассмотреть со всех сторон на странице [упаковки](/ru/qablasdirma).
MD,
            'faq' => [
                ['q' => 'Упаковка входит в заказ?', 'a' => 'Её выбирают отдельно: при сборке коробки бумага идёт после шоколада. Цена каждого рисунка указана на странице упаковки.'],
                ['q' => 'Видно ли фото под бумагой?', 'a' => 'Нет, крышка остаётся под бумагой. В этом и смысл: фото видно, когда подарок открыли.'],
                ['q' => 'Какая бумага подойдёт мужчине?', 'a' => 'Крафт с бечёвкой или тёмная бумага почти без рисунка.'],
            ],
        ],
        'en' => [
            'slug' => 'how-to-choose-gift-wrapping',
            'topic' => 'Wrapping',
            'title' => 'Gift wrapping: how to choose the paper and the ribbon',
            'meta_title' => 'Gift wrapping: choosing paper and ribbon | Nefis',
            'meta_description' => 'How to wrap a gift: colours by occasion, satin ribbon or twine, steps for wrapping at home and the most common mistakes.',
            'excerpt' => 'The first impression of a gift is not what is inside but the paper. Colours by occasion, which ribbon to use, and the mistakes people make at home.',
            'body' => <<<'MD'
## What wrapping does

The half minute before opening is part of the gift. A wrapped box keeps the surprise: the lid with the photo is not seen straight away, first the ribbon comes off, then the paper. For children, tearing the paper is sometimes better than what is inside.

## Colour by occasion

- **Birthday:** bright patterns, light colours.
- **For someone you love:** red, pink, purple.
- **New Year:** green, red, deep blue.
- **For a man:** kraft paper or a dark colour, little pattern.
- **Engagement and wedding:** a light tone, a quiet ribbon.

When in doubt, a simple rule works: patterned paper takes a plain ribbon, plain paper can take a coloured one.

## Satin or twine

Satin ribbon shines and feels festive, so it suits birthdays, romance and New Year. Twine is simpler and more natural and goes well with kraft paper. For a formal gift satin is usually right; among friends, twine.

## If you wrap at home

1. Put the box face down in the middle of the paper.
2. The paper should go all the way round and overlap by two or three centimetres. Trim the rest.
3. Pull the long side tight and tape it, then fold the ends into triangles.
4. Pass the ribbon underneath and tie it on top.

The commonest mistake is taking extra paper "just in case": thick folds gather at the ends and the box looks crooked.

## What to avoid

- Tape showing on the front.
- A forgotten price tag.
- A knot that needs scissors.

We wrap the box in the paper you choose and tie it with a ribbon. You can look at the patterns from every side on the [wrapping page](/en/qablasdirma).
MD,
            'faq' => [
                ['q' => 'Is wrapping included in the order?', 'a' => 'You choose it separately: when making a box, the paper comes after the chocolate. The price of each pattern is on the wrapping page.'],
                ['q' => 'Does the photo show through the paper?', 'a' => 'No, the lid stays under it. That is the point: the photo appears when the gift is opened.'],
                ['q' => 'Which paper suits a man?', 'a' => 'Kraft paper with twine, or dark paper with very little pattern.'],
            ],
        ],
    ],
    [
        'emoji' => '💌',
        'date' => '2027-01-02 03:00',
        'cover' => '2027-polaroid.jpg',
        'designs' => ['hekaye', 'i-love'],
        'slug' => 'polaroid-mektuba-ne-yazmaq',
        'topic' => 'Məktub',
        'title' => 'Polaroid məktuba nə yazmaq: 180 simvol kifayətdir',
        'meta_title' => 'Hədiyyəyə məktub: nə yazmaq, nümunələr | Nefis',
        'meta_description' => 'Hədiyyə qutusunun içinə qoyulan qısa məktub üçün sadə quruluş və hazır nümunələr: sevgiliyə, anaya, dosta və üzr istəmək üçün.',
        'excerpt' => 'Uzun məktub yazmaq çətindir, ona görə çoxu heç yazmır. 180 simvol isə beş dəqiqəlik işdir. Sadə quruluş və hazır nümunələr.',
        'body' => <<<'MD'
## Üç cümləlik quruluş

Boş vərəqin qarşısında donub qalmamaq üçün üç suala cavab verin:

1. Nəyi xatırlayırsınız?
2. Bunun üçün nə hiss edirsiniz?
3. İndi nə arzulayırsınız?

Hər cavab bir cümlədir. Üçü birlikdə artıq məktubdur.

## Nümunələr

**Sevgiliyə.** «Yağışda avtobusu gözlədiyimiz axşamı xatırlayıram. Onda başa düşdüm ki, tələsmək istəmirəm. Kaş bütün avtobuslar geciksin.»

**Anaya.** «Məktəbə gedəndə cibimə konfet qoyardın. İndi növbə məndədir. Ye və gülümsə.»

**Dosta.** «Mən köçəndə qutuları axıra qədər sən daşıdın. Bunu unutmamışam. Bu qutu yüngüldür.»

**Üzr üçün.** «Haqsız idim və gec dedim. Şokolad heç nəyi düzəltmir, amma söhbətə başlamaq üçün yaxşıdır.»

## Qapaqla məktubu bölün

Qapaqda hamının görə biləcəyi qısa söz olsun: ad, tarix, zarafat. Məktubda isə yalnız onun oxuyacağı hissə. Eyni cümləni iki yerdə təkrarlamayın.

## Hansı şəkli qoymaq

Qapaqdakı şəkil seçilmiş, səliqəli olur. Polaroiddə isə əksinə, təsadüfi kadr yaxşı işləyir: gülməli, yarımçıq, heç yerdə paylaşmadığınız. Şəkil qoymasanız da olar, onda mətn polaroidin içində yazılır.

## Göndərməzdən əvvəl

Ucadan oxuyun. Danışanda demədiyiniz söz varsa, onu çıxarın. «Sizi səmimi-qəlbdən təbrik edirəm» yazırsınızsa, amma həyatda belə danışmırsınızsa, məktub başqasının məktubuna oxşayacaq.

Məktubu [polaroid məktub](/mektub) səhifəsində ayrıca və ya dizaynı seçərkən qutunun içinə əlavə etmək olar.
MD,
        'faq' => [
            ['q' => 'Məktuba neçə söz yerləşir?', 'a' => '180 simvola qədər, bu da təxminən üç qısa cümlədir.'],
            ['q' => 'Məktubu qutusuz sifariş etmək olar?', 'a' => 'Bəli, ayrıca da sifariş etmək olar.'],
            ['q' => 'Şəkil mütləqdir?', 'a' => 'Yox. Şəkil olmasa, mətn polaroidin içində yazılır.'],
        ],
        'ru' => [
            'slug' => 'chto-napisat-v-polaroid-pisme',
            'topic' => 'Письмо',
            'title' => 'Что написать в полароид-письме: хватит 180 символов',
            'meta_title' => 'Письмо к подарку: что написать, примеры | Nefis',
            'meta_description' => 'Простая структура и готовые примеры короткого письма в подарочную коробку: любимому человеку, маме, другу и чтобы попросить прощения.',
            'excerpt' => 'Длинное письмо написать трудно, поэтому многие не пишут никакого. А 180 символов — дело пяти минут. Простая структура и примеры.',
            'body' => <<<'MD'
## Структура из трёх предложений

Чтобы не застыть перед пустым листом, ответьте на три вопроса:

1. Что вы вспоминаете?
2. Что вы при этом чувствуете?
3. Чего вы сейчас желаете?

Каждый ответ — одно предложение. Вместе это уже письмо.

## Примеры

**Любимому человеку.** «Помню вечер, когда мы под дождём ждали автобус. Тогда я понял, что не хочу спешить. Пусть опаздывают все автобусы.»

**Маме.** «Ты клала мне в карман конфету перед школой. Теперь моя очередь. Ешь и улыбайся.»

**Другу.** «Когда я переезжал, ты носил коробки до самого конца. Я помню. Эта коробка лёгкая.»

**Чтобы извиниться.** «Я был неправ и сказал об этом поздно. Шоколад ничего не исправит, но с него хорошо начать разговор.»

## Разделите крышку и письмо

На крышке пусть будет короткое, что могут увидеть все: имя, дата, шутка. В письме — то, что прочитает только он. Не повторяйте одну фразу дважды.

## Какое фото положить

На крышку обычно ставят аккуратный, выбранный снимок. В полароиде, наоборот, хорошо работает случайный кадр: смешной, неидеальный, тот, что вы нигде не публиковали. Можно и без фото, тогда текст пишется внутри полароида.

## Перед отправкой

Прочитайте вслух. Если есть слово, которого вы никогда не говорите, уберите его. Когда в письме «сердечно поздравляю Вас», а в жизни вы так не говорите, оно похоже на чужое.

Письмо можно заказать отдельно на странице [полароид-письма](/ru/mektub) или добавить в коробку, когда выбираете дизайн.
MD,
            'faq' => [
                ['q' => 'Сколько текста помещается?', 'a' => 'До 180 символов, это примерно три коротких предложения.'],
                ['q' => 'Можно заказать письмо без коробки?', 'a' => 'Да, его можно заказать и отдельно.'],
                ['q' => 'Фото обязательно?', 'a' => 'Нет. Без фото текст пишется внутри полароида.'],
            ],
        ],
        'en' => [
            'slug' => 'what-to-write-in-a-polaroid-letter',
            'topic' => 'Letter',
            'title' => 'What to write in a polaroid letter: 180 characters is enough',
            'meta_title' => 'A note with a gift: what to write, examples | Nefis',
            'meta_description' => 'A simple structure and ready examples for a short letter inside a gift box: to someone you love, a mother, a friend, and to say sorry.',
            'excerpt' => 'A long letter is hard, so many people write none at all. 180 characters take five minutes. A simple structure and examples.',
            'body' => <<<'MD'
## A three-sentence structure

To avoid freezing in front of a blank page, answer three questions:

1. What do you remember?
2. How does it make you feel?
3. What do you wish for now?

Each answer is one sentence. Together they are already a letter.

## Examples

**To someone you love.** "I remember waiting for the bus with you in the rain. That is when I knew I was in no hurry. May every bus be late."

**To a mother.** "You used to put a sweet in my pocket before school. Now it is my turn. Eat and smile."

**To a friend.** "When I moved, you carried boxes to the very end. I have not forgotten. This one is light."

**To say sorry.** "I was wrong, and I said so late. Chocolate fixes nothing, but it is a good way to start talking."

## Split the lid and the letter

Keep the lid for something short that anyone may see: a name, a date, a joke. The letter is for what only they will read. Do not say the same sentence twice.

## Which photo to use

The lid usually gets a neat, chosen picture. In a polaroid the opposite works: an accidental frame, funny, imperfect, one you never posted. You can also leave the photo out, and the text is written inside the polaroid.

## Before you send it

Read it aloud. If there is a word you never say, take it out. When a letter says "my heartfelt congratulations" and you do not talk like that, it sounds like somebody else's.

You can order the letter on its own from the [polaroid letter](/en/mektub) page, or add it to a box while choosing a design.
MD,
            'faq' => [
                ['q' => 'How much text fits?', 'a' => 'Up to 180 characters, which is about three short sentences.'],
                ['q' => 'Can I order the letter without a box?', 'a' => 'Yes, it can be ordered on its own.'],
                ['q' => 'Is a photo required?', 'a' => 'No. Without one, the text is written inside the polaroid.'],
            ],
        ],
    ],
    [
        'emoji' => '🌷',
        'date' => '2027-01-02 02:00',
        'cover' => '2027-8-mart.jpg',
        'designs' => ['alyonka-aze-sytle-vol-1', 'kinder-vol-2', 'family-frame'],
        'slug' => '8-mart-ucun-tebrik-sozleri',
        'topic' => '8 Mart',
        'title' => '8 Mart təbrikləri: anaya, həyat yoldaşına, həmkara qısa sözlər',
        'meta_title' => '8 Mart təbrikləri: qısa və səmimi sözlər | Nefis',
        'meta_description' => '8 Mart üçün qısa təbriklər: anaya, nənəyə, həyat yoldaşına, bacıya, müəlliməyə və iş yoldaşlarına. Nə yazmaq və nədən qaçmaq lazımdır.',
        'excerpt' => '8 Martda bir qadına yox, bir neçəsinə yazırsınız: anaya, bacıya, həmkara. Hər biri üçün ayrı qısa sözlər.',
        'body' => <<<'MD'
## Niyə hamıya eyni mesaj göndərmək olmaz

8 Mart səhəri telefon eyni şəkillər və eyni şeirlərlə dolur. Kopyalanmış təbrik oxunmur, sadəcə «sağ ol» yazılır. Bir cümlə kifayətdir, amma o cümlə yalnız ona aid olmalıdır.

## Anaya və nənəyə

- «Bildiyim hər yaxşı şey səndəndir»
- «Zəng edəndə səsin hələ də evdir»
- «Nənə, sənin resepti heç kim təkrarlaya bilmir»
- «Bu dəfə sən otur, çayı mən gətirirəm»

Son cümləni yazırsınızsa, çayı da gətirin.

## Həyat yoldaşına

- «Bu evin işığı səndən gəlir»
- «Gördüyün, amma demədiyin hər iş üçün»
- «Yenə səninlə, yenə xoşbəxt»

## Bacıya və rəfiqəyə

- «Sirlərimin arxivi»
- «Uşaqlıqdan bəri mənim tərəfimdə»
- «Paltarımı qaytar. Bayramın mübarək»

## Həmkarlara

Burada xarici görünüş barədə kompliment yox, iş barədə hörmət yazın:

- «Sizinlə işləmək rahatdır»
- «Komandanı siz saxlayırsınız»
- «Bayramınız mübarək, hörmətlə komandanız»

Bütün qadın həmkarlara eyni hədiyyəni verin: fərq qoymaq bayramı korlaya bilər. Bir neçə nəfər üçün kiçik [mini box](/mini-box) şokoladları rahatdır.

## Gül, yoxsa qutu

İkisi bir-birinə mane olmur. Gül bayram günü gözəldir, üstündə şəkil və söz olan qutu isə sonra da rəfdə qalır. Yalnız birini seçirsinizsə, onun hansını daha çox saxlayacağını düşünün.

## Vaxtı nəzərə alın

Martın ilk günlərində sifarişlər çoxalır. Ən tez hansı tarixi seçə biləcəyinizi sifariş səhifəsi göstərir.

Dizaynlar [8 Mart hədiyyələri](/hediyye/8-mart) səhifəsindədir.
MD,
        'faq' => [
            ['q' => 'Anaya 8 Martda nə yazmaq?', 'a' => 'Konkret bir xatirə: onun yeməyi, səsi, öyrətdiyi bir şey. «Ən yaxşı ana» yazmaqdansa, niyə ən yaxşı olduğunu bir cümlə ilə deyin.'],
            ['q' => 'Həmkarlara nə hədiyyə etmək olar?', 'a' => 'Hamıya eyni, kiçik bir şey. Hazır yazılı mini şokoladlar və ya şirkətin adı olan qutular uyğundur.'],
            ['q' => 'Bir sifarişdə bir neçə fərqli qutu ola bilər?', 'a' => 'Bəli, hər birini ayrıca hazırlayıb səbətə əlavə edin: fərqli şəkil, fərqli söz.'],
        ],
        'ru' => [
            'slug' => 'pozdravleniya-s-8-marta',
            'topic' => '8 Марта',
            'title' => 'Поздравления с 8 Марта: короткие слова маме, жене, коллеге',
            'meta_title' => 'Короткие поздравления с 8 Марта | Nefis',
            'meta_description' => 'Короткие поздравления с 8 Марта: маме, бабушке, жене, сестре, учительнице и коллегам. Что написать и чего лучше избегать.',
            'excerpt' => '8 Марта вы пишете не одной женщине, а нескольким: маме, сестре, коллеге. Отдельные короткие слова для каждой.',
            'body' => <<<'MD'
## Почему не стоит отправлять всем одно и то же

Утром 8 Марта телефон заполняют одинаковые картинки и одинаковые стихи. Скопированное поздравление не читают, на него просто отвечают «спасибо». Достаточно одной фразы, но такой, которая относится только к ней.

## Маме и бабушке

- «Всё хорошее, что я умею, от тебя»
- «Твой голос в трубке — это до сих пор дом»
- «Бабушка, твой рецепт никто не может повторить»
- «Сегодня ты сидишь, а чай приношу я»

Если пишете последнюю фразу, чай действительно принесите.

## Жене

- «Свет в этом доме от тебя»
- «За всё, что ты делаешь и о чём не говоришь»
- «Снова с тобой, снова счастлив»

## Сестре и подруге

- «Хранительнице моих секретов»
- «С детства на моей стороне»
- «Верни мою кофту. С праздником»

## Коллегам

Здесь лучше писать не о внешности, а об уважении к работе:

- «С вами легко работать»
- «Команда держится на вас»
- «С праздником, с уважением, ваша команда»

Дарите всем коллегам одинаково: разница может испортить праздник. На нескольких человек удобны маленькие шоколадки [mini box](/ru/mini-box).

## Цветы или коробка

Одно другому не мешает. Цветы хороши в сам праздник, а коробка с фото и словами остаётся на полке и потом. Если выбираете что-то одно, подумайте, что она дольше сохранит.

## Учтите время

В первые дни марта заказов становится больше. Ближайшую доступную дату показывает страница заказа.

Дизайны на странице [подарков на 8 Марта](/ru/podarki/8-marta).
MD,
            'faq' => [
                ['q' => 'Что написать маме на 8 Марта?', 'a' => 'Конкретное воспоминание: её блюдо, голос, то, чему она научила. Вместо «лучшая мама» скажите одной фразой, почему она лучшая.'],
                ['q' => 'Что подарить коллегам?', 'a' => 'Всем одинаковое и небольшое. Подойдут мини-шоколадки с готовой надписью или коробки с названием компании.'],
                ['q' => 'Можно в одном заказе сделать несколько разных коробок?', 'a' => 'Да, соберите каждую отдельно и добавьте в корзину: своё фото, свои слова.'],
            ],
        ],
        'en' => [
            'slug' => 'womens-day-messages',
            'topic' => '8 March',
            'title' => '8 March messages: short words for a mother, a wife, a colleague',
            'meta_title' => 'Short messages for 8 March, Women\'s Day | Nefis',
            'meta_description' => 'Short Women\'s Day messages for a mother, grandmother, wife, sister, teacher and colleagues. What to write and what to avoid.',
            'excerpt' => 'On 8 March you write not to one woman but to several: your mother, your sister, a colleague. Separate short words for each.',
            'body' => <<<'MD'
## Why one message for everyone does not work

On the morning of 8 March phones fill up with the same pictures and the same poems. A copied greeting is not read, only answered with "thanks". One sentence is enough, as long as it belongs to her alone.

## For a mother or grandmother

- "Every good thing I know came from you"
- "Your voice on the phone is still home"
- "Grandma, nobody can repeat your recipe"
- "Today you sit, and I bring the tea"

If you write the last one, do bring the tea.

## For a wife

- "The light in this house comes from you"
- "For everything you do and never mention"
- "With you again, happy again"

## For a sister or a friend

- "Keeper of my secrets"
- "On my side since childhood"
- "Give my sweater back. Happy 8 March"

## For colleagues

Write about respect for their work rather than how they look:

- "You are easy to work with"
- "You hold this team together"
- "Happy 8 March, with respect, your team"

Give every colleague the same thing: a difference can spoil the day. For several people, the small [mini box](/en/mini-box) chocolates are convenient.

## Flowers or a box

One does not rule out the other. Flowers are lovely on the day; a box with a photo and words stays on the shelf afterwards. If you choose only one, think about which she would keep longer.

## Mind the time

Orders pick up in the first days of March. The order page shows the earliest date you can choose.

The designs are on the [8 March gifts](/en/gifts/womens-day-8-march) page.
MD,
            'faq' => [
                ['q' => 'What should I write to my mother?', 'a' => 'One concrete memory: her cooking, her voice, something she taught you. Instead of "best mum", say in one sentence why she is.'],
                ['q' => 'What can I give colleagues?', 'a' => 'The same small thing for everyone. Mini chocolates with a ready-made line, or boxes with the company name, both work.'],
                ['q' => 'Can one order hold several different boxes?', 'a' => 'Yes, make each one separately and add it to the basket, each with its own photo and words.'],
            ],
        ],
    ],
    [
        'emoji' => '🌱',
        'date' => '2027-01-02 01:00',
        'cover' => '2027-novruz.jpg',
        'designs' => ['alyonka-aze-sytle', 'family-frame'],
        'slug' => 'novruz-ucun-hediyye-fikirleri',
        'topic' => 'Novruz',
        'title' => 'Novruz hədiyyələri: qonağa, uşağa və böyüklərə nə aparmaq',
        'meta_title' => 'Novruz hədiyyəsi fikirləri və qısa təbriklər | Nefis',
        'meta_description' => 'Novruzda qonaq gedəndə nə aparmaq: böyüklərə, uşaqlara, qonşulara hədiyyə fikirləri, qısa Novruz təbrikləri və xonçaya əlavə.',
        'excerpt' => 'Novruzda evlərə əliboş getmirlər. Kimə nə aparmaq, xonçaya nə əlavə etmək və bir cümlə ilə necə təbrik etmək.',
        'body' => <<<'MD'
## Novruz hədiyyəsi başqalarından nə ilə fərqlənir

Ad günündə hədiyyə bir nəfər üçündür. Novruzda isə evə gedirsiniz, yəni hədiyyə bütün ailənin olur. Ona görə bölüşülə bilən şey yaxşıdır: süfrəyə qoyulur, hamı dadır, söhbət başlayır.

## Böyüklərin yanına gedəndə

Nənə və babaya bahalı əşya yox, diqqət lazımdır. Ailənin köhnə şəklini tapın, o şəkil qutunun üstündə süfrənin ən çox baxılan yerinə çevriləcək. Milli naxışlı dizaynlar bayram süfrəsinə uyğundur.

Kağız şəkli telefonla çəkirsinizsə, onu pəncərənin yanında, kölgə salmadan edin.

## Uşaqlar üçün

Uşaq papaq atanda nə düşəcəyini gözləyir. Paya adı yazılmış bir şey qoyun: öz adını görən uşaq konfeti yox, qutunu göstərməyə başlayır. Bir neçə uşaq varsa, hamıya eyni ölçüdə olsun, yoxsa bayram mübahisə ilə bitir.

## Qonşular və həmkarlar

Burada say vacibdir, ona görə kiçik şokoladlar rahatdır. Bir boşqab şəkərbura və paxlavanın yanına bir-iki ədəd qoymaq kifayətdir.

## Xonçaya əlavə

Səməni, şam, boyanmış yumurta, qoz-fındıq və şirniyyat yerində qalır. Şəkilli qutu onları əvəz etmir, kənarda durur və xonçanı sizin xonçanız edir. Yaşıl, qırmızı və qızılı rənglər səməni ilə yaxşı uyuşur.

## Qısa təbriklər

- «Novruzunuz mübarək, süfrəniz bərəkətli olsun»
- «Yaz evinizə bizdən əvvəl çatsın»
- «Səməniniz göy, ocağınız isti olsun»
- «Bu il də bir süfrədə»

## Vaxt

Bayram günlərində yollar və poçt yüklü olur, ona görə hədiyyəni son çərşənbəyə saxlamayın. Ən tez hansı günü seçə biləcəyinizi sifariş səhifəsi göstərir.

Dizaynlar [Novruz hədiyyələri](/hediyye/novruz) səhifəsindədir.
MD,
        'faq' => [
            ['q' => 'Novruzda qonaq gedəndə nə aparmaq olar?', 'a' => 'Süfrəyə qoyula bilən bir şey: şirniyyat, çərəz, şokolad. Böyüklər üçün üstündə ailə şəkli olan qutu xatirə kimi qalır.'],
            ['q' => 'Ailə şəkli üçün hansı dizayn uyğundur?', 'a' => '«Family Frame»: milli ornamentli çərçivədə ailə şəkli və «Xoşbəxt ailə tablosu» yazısı.'],
            ['q' => 'Bölgəyə göndərmək olar?', 'a' => 'Bəli, poçtla. Bayramdan əvvəl poçt yüklü ola bilər, ona görə bir neçə gün ehtiyat saxlayın.'],
        ],
        'ru' => [
            'slug' => 'idei-podarkov-na-novruz',
            'topic' => 'Новруз',
            'title' => 'Подарки на Новруз: что принести в гости, детям и старшим',
            'meta_title' => 'Идеи подарков на Новруз и короткие поздравления | Nefis',
            'meta_description' => 'Что принести в гости на Новруз: идеи подарков старшим, детям и соседям, короткие поздравления и что добавить на хончу.',
            'excerpt' => 'На Новруз в гости не ходят с пустыми руками. Что кому принести, что добавить на хончу и как поздравить одной фразой.',
            'body' => <<<'MD'
## Чем подарок на Новруз отличается от других

На день рождения подарок для одного человека. На Новруз вы идёте в дом, и подарок достаётся всей семье. Поэтому хорошо то, чем можно поделиться: поставили на стол, все попробовали, разговор начался.

## Когда идёте к старшим

Бабушке и дедушке нужна не дорогая вещь, а внимание. Найдите старую семейную фотографию: на коробке она станет тем, на что за столом смотрят больше всего. К праздничному столу подходят дизайны с национальными узорами.

Если переснимаете бумажную фотографию телефоном, делайте это у окна и не закрывайте свет.

## Детям

На Новруз дети подбрасывают к дверям шапку и ждут, что в ней окажется. Положите туда что-то с именем: ребёнок, увидевший своё имя, показывает всем не конфету, а коробку. Если детей несколько, пусть у всех будет одинаковый размер, иначе праздник закончится спором.

## Соседям и коллегам

Здесь важно количество, поэтому удобны маленькие шоколадки. Достаточно положить одну-две рядом с тарелкой шекербуры и пахлавы.

## Дополнение к хонче

Семени, свечи, крашеные яйца, орехи и сладости остаются на месте. Коробка с фото их не заменяет, она стоит рядом и делает хончу именно вашей. С зеленью семени хорошо сочетаются зелёный, красный и золотой.

## Короткие поздравления

- «С Новрузом, пусть стол будет щедрым»
- «Пусть весна придёт к вам раньше нас»
- «Зелёной семени и тёплого дома»
- «И в этом году за одним столом»

## Время

В праздничные дни дороги и почта загружены, поэтому не откладывайте подарок до последнего вторника. Ближайшую доступную дату показывает страница заказа.

Дизайны на странице [подарков на Новруз](/ru/podarki/na-novruz).
MD,
            'faq' => [
                ['q' => 'Что принести в гости на Новруз?', 'a' => 'То, что можно поставить на стол: сладости, орехи, шоколад. Для старших на память останется коробка с семейной фотографией.'],
                ['q' => 'Какой дизайн подойдёт для семейного фото?', 'a' => '«Family Frame»: семейное фото в рамке с национальным орнаментом и надпись «Xoşbəxt ailə tablosu» («Портрет счастливой семьи»).'],
                ['q' => 'Можно отправить в регион?', 'a' => 'Да, почтой. Перед праздником почта бывает загружена, поэтому оставьте несколько дней в запасе.'],
            ],
        ],
        'en' => [
            'slug' => 'novruz-gift-ideas',
            'topic' => 'Novruz',
            'title' => 'Novruz gifts: what to bring to hosts, children and elders',
            'meta_title' => 'Novruz gift ideas and short greetings | Nefis',
            'meta_description' => 'What to bring when visiting at Novruz: gift ideas for elders, children and neighbours, short greetings and what to add to the khoncha.',
            'excerpt' => 'At Novruz nobody visits empty-handed. What to bring to whom, what to add to the khoncha, and how to greet people in one sentence.',
            'body' => <<<'MD'
## How a Novruz gift differs

Novruz is the spring holiday celebrated in Azerbaijan in March. A birthday gift is for one person; at Novruz you visit a home, so the gift belongs to the whole family. Something to share works best: it goes on the table, everyone tastes it, and the conversation starts.

## Visiting elders

Grandparents need attention more than an expensive object. Find an old family photo: on a box it becomes the thing everyone at the table looks at. Designs with national patterns suit the holiday table.

If you photograph an old print with your phone, do it by a window without blocking the light.

## For children

At Novruz children leave a cap at the door and wait to see what lands in it. Put in something with a name on it: a child who sees their own name shows everyone the box, not the sweet. With several children, keep the size the same, or the holiday ends in an argument.

## Neighbours and colleagues

Here the number matters, so small chocolates are handy. One or two beside a plate of shekerbura and pakhlava are enough.

## Adding to the khoncha

The sprouted wheat, candles, painted eggs, nuts and sweets stay where they are. A photo box does not replace them; it stands beside them and makes the tray yours. Green, red and gold go well with the wheat.

## Short greetings

- "Happy Novruz, may your table be full"
- "May spring reach you before we do"
- "A green semeni and a warm home"
- "One table again this year"

## Timing

Roads and post are busy around the holiday, so do not leave the gift to the last Tuesday before it. The order page shows the earliest day you can choose.

The designs are on the [Novruz gifts](/en/gifts/novruz-gift) page.
MD,
            'faq' => [
                ['q' => 'What should I bring when visiting at Novruz?', 'a' => 'Something for the table: sweets, nuts, chocolate. For elders, a box with a family photo stays as a keepsake.'],
                ['q' => 'Which design suits a family photo?', 'a' => '"Family Frame": a family photo in a frame of national ornament, with the words "Xoşbəxt ailə tablosu" (portrait of a happy family).'],
                ['q' => 'Can it be sent outside Baku?', 'a' => 'Yes, by post. The post can be busy before the holiday, so leave a few days to spare.'],
            ],
        ],
    ],
];
