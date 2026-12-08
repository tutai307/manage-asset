<?php

/*
 * One short scripted exchange for each starter role-play scenario, keyed by the scenario's English
 * title, used by SchoolActivitySeeder to give students a believable role-play history.
 *
 * Original text written for this project (never from the Global Success books). Each turn is what
 * the AI partner says before the student's line, the line as a confident student says it, the same
 * line with a typical Vietnamese learner's mistake, and the feedback for that mistake. The first
 * AI line is the scenario's own opening line; `end` is the partner's closing line.
 *
 * @return array<string, array{turns: list<array{ai: ?string, good: string, mistake: string, note_vi: string, note_en: string}>, end: string}>
 */

return [
    'Meeting a new classmate' => [
        'turns' => [
            ['ai' => null, 'good' => 'Yes, it is. Please sit down. My name is Lan.', 'mistake' => 'Yes, it free. Please sit down. My name Lan.', 'note_vi' => 'Câu cần động từ "is": "it is free", "My name is Lan".', 'note_en' => 'The sentence needs the verb "is": "it is free", "My name is Lan".'],
            ['ai' => 'Thanks, Lan! I\'m Minh. Which subject do you like best?', 'good' => 'I like English best. It is very interesting.', 'mistake' => 'I like English best. It very interesting.', 'note_vi' => 'Thiếu "is" trước tính từ: "It is very interesting".', 'note_en' => 'Use "is" before an adjective: "It is very interesting".'],
            ['ai' => 'Cool! Can you show me the library after class?', 'good' => 'Sure! I can show you the library at break time.', 'mistake' => 'Sure! I can showing you the library at break time.', 'note_vi' => 'Sau "can" dùng động từ nguyên mẫu: "can show".', 'note_en' => 'After "can", use the base verb: "can show".'],
        ],
        'end' => 'Great, thank you! I\'m happy to sit next to you.',
    ],
    'Meeting a foreign visitor' => [
        'turns' => [
            ['ai' => null, 'good' => 'Hello Emma! My name is Huy. Welcome to our school.', 'mistake' => 'Hello Emma! My name Huy. Welcome to our school.', 'note_vi' => 'Cần "is": "My name is Huy".', 'note_en' => 'Use "is": "My name is Huy".'],
            ['ai' => 'Thank you, Huy! How old are you, and which class are you in?', 'good' => 'I am twelve years old and I am in class 6A.', 'mistake' => 'I have twelve years old and I in class 6A.', 'note_vi' => 'Nói tuổi dùng "I am ... years old", không dùng "have".', 'note_en' => 'Give your age with "I am ... years old", not "have".'],
            ['ai' => 'Nice! What do you like about your school?', 'good' => 'I like my teachers and the big school garden.', 'mistake' => 'I like my teacher and the garden school big.', 'note_vi' => 'Tính từ đứng trước danh từ: "the big school garden".', 'note_en' => 'Adjectives come before the noun: "the big school garden".'],
        ],
        'end' => 'It sounds lovely. Thanks for talking with me, Huy!',
    ],
    'Showing a family photo' => [
        'turns' => [
            ['ai' => null, 'good' => 'This is my family. These are my parents and my little brother.', 'mistake' => 'This is my family. This are my parents and my little brother.', 'note_vi' => 'Danh từ số nhiều dùng "These are".', 'note_en' => 'Use "These are" with a plural noun.'],
            ['ai' => 'Your brother looks funny! How old is he?', 'good' => 'He is five years old. He likes playing with cars.', 'mistake' => 'He is five years old. He like playing with cars.', 'note_vi' => 'Chủ ngữ "He" thì động từ thêm "s": "He likes".', 'note_en' => 'With "he", add "s" to the verb: "He likes".'],
            ['ai' => 'And what does your mother do?', 'good' => 'She is a nurse. She works in a hospital near my house.', 'mistake' => 'She is nurse. She work in a hospital near my house.', 'note_vi' => 'Nói nghề cần "a": "a nurse"; và "She works".', 'note_en' => 'Say "a nurse", and "She works".'],
        ],
        'end' => 'What a nice family! Thank you for showing me.',
    ],
    'Talking about weekends with family' => [
        'turns' => [
            ['ai' => null, 'good' => 'We usually go to my grandparents\' house on Sunday.', 'mistake' => 'We usually goes to my grandparents house on Sunday.', 'note_vi' => '"We" đi với "go"; sở hữu số nhiều viết "grandparents\'".', 'note_en' => '"We" takes "go"; the plural possessive is "grandparents\'".'],
            ['ai' => 'That sounds nice. What do you do there?', 'good' => 'We cook lunch together and I help my grandmother in the garden.', 'mistake' => 'We cook lunch together and I helps my grandmother in garden.', 'note_vi' => '"I help" (không thêm s) và "in the garden".', 'note_en' => '"I help" (no s) and "in the garden".'],
            ['ai' => 'Do you ever go out together?', 'good' => 'Sometimes we go to the park and play badminton.', 'mistake' => 'Sometime we go to park and play the badminton.', 'note_vi' => 'Dùng "Sometimes", "the park"; môn thể thao không có "the".', 'note_en' => 'Say "Sometimes" and "the park"; no "the" before a sport.'],
        ],
        'end' => 'Your weekends sound fun. Have a great Sunday!',
    ],
    'Asking a classmate for help' => [
        'turns' => [
            ['ai' => null, 'good' => 'I don\'t understand the maths homework. Can you help me?', 'mistake' => 'I not understand the maths homework. Can you help me?', 'note_vi' => 'Phủ định ở hiện tại đơn dùng "don\'t": "I don\'t understand".', 'note_en' => 'Make the present simple negative with "don\'t": "I don\'t understand".'],
            ['ai' => 'Of course! Which exercise is difficult?', 'good' => 'Exercise three is difficult for me.', 'mistake' => 'Exercise three is difficult with me.', 'note_vi' => 'Dùng "difficult for me".', 'note_en' => 'Use "difficult for me".'],
            ['ai' => 'OK, let\'s do it together at break time.', 'good' => 'Thank you so much! You are very kind.', 'mistake' => 'Thank you so much! You very kind.', 'note_vi' => 'Cần "are": "You are very kind".', 'note_en' => 'Use "are": "You are very kind".'],
        ],
        'end' => 'No problem. Friends help each other!',
    ],
    'Talking about your timetable' => [
        'turns' => [
            ['ai' => null, 'good' => 'It starts at seven o\'clock in the morning.', 'mistake' => 'It start at seven o\'clock in the morning.', 'note_vi' => 'Chủ ngữ "It" thì "starts".', 'note_en' => 'With "it", say "starts".'],
            ['ai' => 'That\'s early! How many lessons do you have each day?', 'good' => 'We have five lessons in the morning.', 'mistake' => 'We have five lesson in the morning.', 'note_vi' => 'Số nhiều thêm "s": "five lessons".', 'note_en' => 'Plural needs "s": "five lessons".'],
            ['ai' => 'What is your favourite day of the week?', 'good' => 'I like Thursday because we have English and music.', 'mistake' => 'I like Thursday because we have English and the music.', 'note_vi' => 'Tên môn học không có "the".', 'note_en' => 'No "the" before a school subject.'],
        ],
        'end' => 'Thursday sounds great. Thanks for telling me!',
    ],
    'A day in your life' => [
        'turns' => [
            ['ai' => null, 'good' => 'I get up at half past five every day.', 'mistake' => 'I get up at five half every day.', 'note_vi' => 'Giờ rưỡi nói "half past five".', 'note_en' => 'Say "half past five".'],
            ['ai' => 'Wow, early! What do you do after school?', 'good' => 'I do my homework and then I help my mother cook dinner.', 'mistake' => 'I do my homework and then I help my mother cooks dinner.', 'note_vi' => 'Sau "help someone" dùng động từ nguyên mẫu: "help my mother cook".', 'note_en' => 'After "help someone", use the base verb: "help my mother cook".'],
            ['ai' => 'And what time do you go to bed?', 'good' => 'I usually go to bed at ten o\'clock.', 'mistake' => 'I usually go to the bed at ten o\'clock.', 'note_vi' => 'Cụm cố định: "go to bed" (không có "the").', 'note_en' => 'The phrase is "go to bed", with no "the".'],
        ],
        'end' => 'Thank you! That helps a lot with my project.',
    ],
    'Planning study time' => [
        'turns' => [
            ['ai' => null, 'good' => 'I have a football practice on Monday and Wednesday.', 'mistake' => 'I have football practice in Monday and Wednesday.', 'note_vi' => 'Thứ trong tuần đi với "on": "on Monday".', 'note_en' => 'Days take "on": "on Monday".'],
            ['ai' => 'OK. Are you free on Tuesday evening?', 'good' => 'Yes, I am free after seven o\'clock.', 'mistake' => 'Yes, I free after seven o\'clock.', 'note_vi' => 'Cần "am": "I am free".', 'note_en' => 'Use "am": "I am free".'],
            ['ai' => 'Perfect. What would you like to practise most?', 'good' => 'I want to practise speaking because I am shy.', 'mistake' => 'I want practise speaking because I am shy.', 'note_vi' => '"want" + "to" + động từ: "want to practise".', 'note_en' => '"want" takes "to": "want to practise".'],
        ],
        'end' => 'Great, see you on Tuesday at seven!',
    ],
    'Joining a school club' => [
        'turns' => [
            ['ai' => null, 'good' => 'I enjoy drawing and taking photos.', 'mistake' => 'I enjoy draw and take photos.', 'note_vi' => 'Sau "enjoy" dùng V-ing: "enjoy drawing".', 'note_en' => 'After "enjoy", use -ing: "enjoy drawing".'],
            ['ai' => 'Then the Art Club is perfect for you! When are you free?', 'good' => 'I am free on Friday afternoon.', 'mistake' => 'I am free in Friday afternoon.', 'note_vi' => 'Dùng "on Friday afternoon".', 'note_en' => 'Say "on Friday afternoon".'],
            ['ai' => 'Great. Do you have any questions about the club?', 'good' => 'How many members are there in the club?', 'mistake' => 'How many member are there in the club?', 'note_vi' => '"How many" + danh từ số nhiều: "members".', 'note_en' => '"How many" takes a plural noun: "members".'],
        ],
        'end' => 'About twenty. Welcome to the Art Club!',
    ],
    'Chatting about hobbies' => [
        'turns' => [
            ['ai' => null, 'good' => 'I like reading comics and playing football.', 'mistake' => 'I like read comics and play football.', 'note_vi' => 'Sau "like" nên dùng V-ing: "like reading".', 'note_en' => 'After "like", use -ing: "like reading".'],
            ['ai' => 'Cool! How often do you play football?', 'good' => 'I play football with my friends twice a week.', 'mistake' => 'I play football with my friends two times in week.', 'note_vi' => 'Nói tần suất: "twice a week".', 'note_en' => 'For frequency, say "twice a week".'],
            ['ai' => 'Who is your favourite player?', 'good' => 'My favourite player is Quang Hai because he is very fast.', 'mistake' => 'My favourite player is Quang Hai because he very fast.', 'note_vi' => 'Cần "is": "he is very fast".', 'note_en' => 'Use "is": "he is very fast".'],
        ],
        'end' => 'Nice choice! Maybe we can play together one day.',
    ],
    'Ordering at a noodle shop' => [
        'turns' => [
            ['ai' => null, 'good' => 'I\'d like a bowl of beef noodles, please.', 'mistake' => 'I like a bowl of beef noodle, please.', 'note_vi' => 'Gọi món lịch sự dùng "I\'d like"; "noodles" số nhiều.', 'note_en' => 'Order politely with "I\'d like"; "noodles" is plural.'],
            ['ai' => 'Sure. Would you like something to drink?', 'good' => 'Yes, a glass of orange juice, please.', 'mistake' => 'Yes, a glass orange juice, please.', 'note_vi' => 'Cần "of": "a glass of orange juice".', 'note_en' => 'Use "of": "a glass of orange juice".'],
            ['ai' => 'Here you are. Anything else?', 'good' => 'No, thank you. How much is it?', 'mistake' => 'No, thank you. How many is it?', 'note_vi' => 'Hỏi giá dùng "How much".', 'note_en' => 'Ask about price with "How much".'],
        ],
        'end' => 'That\'s 50,000 dong. Enjoy your meal!',
    ],
    'Recommending Vietnamese food' => [
        'turns' => [
            ['ai' => null, 'good' => 'You should try pho. It is very delicious.', 'mistake' => 'You should to try pho. It is very delicious.', 'note_vi' => 'Sau "should" dùng động từ nguyên mẫu, không có "to".', 'note_en' => 'After "should", use the base verb without "to".'],
            ['ai' => 'What is in pho?', 'good' => 'It has rice noodles, beef and some herbs.', 'mistake' => 'It have rice noodles, beef and some herb.', 'note_vi' => '"It has"; "herbs" số nhiều.', 'note_en' => '"It has"; "herbs" is plural.'],
            ['ai' => 'Where can I eat it here?', 'good' => 'There is a good restaurant near the beach.', 'mistake' => 'It has a good restaurant near the beach.', 'note_vi' => 'Nói "có" một nơi dùng "There is", không dùng "It has".', 'note_en' => 'To say a place exists, use "There is", not "It has".'],
        ],
        'end' => 'Thank you! I will try it tonight.',
    ],
    'Buying a T-shirt' => [
        'turns' => [
            ['ai' => null, 'good' => 'Yes, please. I\'m looking for a blue T-shirt.', 'mistake' => 'Yes, please. I look for a blue T-shirt.', 'note_vi' => 'Việc đang làm dùng hiện tại tiếp diễn: "I\'m looking for".', 'note_en' => 'For what you are doing now, use "I\'m looking for".'],
            ['ai' => 'What size do you wear?', 'good' => 'I wear size M. Can I try it on?', 'mistake' => 'I wear size M. Can I try on it?', 'note_vi' => 'Đại từ đứng giữa: "try it on".', 'note_en' => 'The pronoun goes in the middle: "try it on".'],
            ['ai' => 'Of course. The fitting room is over there.', 'good' => 'It fits well. How much is it?', 'mistake' => 'It fit well. How much it is?', 'note_vi' => '"It fits"; câu hỏi đảo: "How much is it?".', 'note_en' => '"It fits"; the question is "How much is it?".'],
        ],
        'end' => 'It\'s 120,000 dong. Thank you for shopping with us!',
    ],
    'Buying a birthday present' => [
        'turns' => [
            ['ai' => null, 'good' => 'Yes, I want to buy a present for my best friend.', 'mistake' => 'Yes, I want buy a present for my best friend.', 'note_vi' => '"want to buy".', 'note_en' => 'Say "want to buy".'],
            ['ai' => 'How lovely! What does your friend like?', 'good' => 'She likes music and cute things.', 'mistake' => 'She like music and cute thing.', 'note_vi' => '"She likes"; "things" số nhiều.', 'note_en' => '"She likes"; "things" is plural.'],
            ['ai' => 'How about this music box? It\'s very popular.', 'good' => 'It is beautiful! I will take it.', 'mistake' => 'It is beautiful! I take it.', 'note_vi' => 'Quyết định ngay lúc nói dùng "I will take it".', 'note_en' => 'For a decision made now, say "I will take it".'],
        ],
        'end' => 'Great choice. I\'ll wrap it for you!',
    ],
    'Helping a lost tourist' => [
        'turns' => [
            ['ai' => null, 'good' => 'Go straight and turn left at the traffic lights.', 'mistake' => 'Go straight and turn the left at the traffic light.', 'note_vi' => '"turn left" (không có "the"); "traffic lights".', 'note_en' => '"turn left" (no "the"); "traffic lights".'],
            ['ai' => 'Turn left at the traffic lights. Is it far?', 'good' => 'No, it isn\'t. It is about five minutes on foot.', 'mistake' => 'No, it isn\'t. It is about five minutes by foot.', 'note_vi' => 'Đi bộ nói "on foot".', 'note_en' => 'Say "on foot".'],
            ['ai' => 'Great. What is next to the market?', 'good' => 'There is a big bookshop next to it.', 'mistake' => 'There is a big bookshop next it.', 'note_vi' => 'Cần "to": "next to it".', 'note_en' => 'Use "to": "next to it".'],
        ],
        'end' => 'Thank you so much for your help!',
    ],
    'Finding the library' => [
        'turns' => [
            ['ai' => null, 'good' => 'Yes, please. Where is the library?', 'mistake' => 'Yes, please. Where the library is?', 'note_vi' => 'Câu hỏi đảo trợ động từ: "Where is the library?".', 'note_en' => 'Invert the question: "Where is the library?".'],
            ['ai' => 'It\'s on Tran Phu Street, opposite the post office.', 'good' => 'How can I get there?', 'mistake' => 'How can I get to there?', 'note_vi' => '"get there" không có "to".', 'note_en' => '"get there" has no "to".'],
            ['ai' => 'Take the second right and walk for two minutes.', 'good' => 'Take the second right. Thank you very much!', 'mistake' => 'Take the two right. Thank you very much!', 'note_vi' => 'Dùng số thứ tự: "the second right".', 'note_en' => 'Use the ordinal: "the second right".'],
        ],
        'end' => 'You\'re welcome. Enjoy your reading!',
    ],
    'Planning a picnic' => [
        'turns' => [
            ['ai' => null, 'good' => 'The weather will be sunny on Saturday.', 'mistake' => 'The weather is going be sunny on Saturday.', 'note_vi' => 'Dự đoán dùng "will be" hoặc "is going to be".', 'note_en' => 'For a forecast, say "will be" or "is going to be".'],
            ['ai' => 'Great! What should we bring?', 'good' => 'We should bring some sandwiches and a lot of water.', 'mistake' => 'We should bring some sandwich and a lot of waters.', 'note_vi' => '"sandwiches" số nhiều; "water" không đếm được.', 'note_en' => '"sandwiches" is plural; "water" is uncountable.'],
            ['ai' => 'Where shall we meet?', 'good' => 'Let\'s meet at the school gate at eight o\'clock.', 'mistake' => 'Let\'s to meet at the school gate at eight o\'clock.', 'note_vi' => 'Sau "Let\'s" dùng động từ nguyên mẫu.', 'note_en' => 'After "Let\'s", use the base verb.'],
        ],
        'end' => 'Perfect. See you on Saturday!',
    ],
    'Weather around the world' => [
        'turns' => [
            ['ai' => null, 'good' => 'It is hot and sunny in Vietnam today.', 'mistake' => 'It hot and sunny in Vietnam today.', 'note_vi' => 'Cần "is": "It is hot".', 'note_en' => 'Use "is": "It is hot".'],
            ['ai' => 'Lucky you! Does it ever snow in Vietnam?', 'good' => 'It sometimes snows in Sa Pa in winter.', 'mistake' => 'It sometimes snow in Sa Pa in the winter.', 'note_vi' => 'Chủ ngữ "It" thì "snows".', 'note_en' => 'With "it", say "snows".'],
            ['ai' => 'Which season do you like best?', 'good' => 'I like autumn best because it is cool.', 'mistake' => 'I like the autumn most because it cool.', 'note_vi' => 'Nói "like ... best"; cần "is": "it is cool".', 'note_en' => 'Say "like ... best"; use "is": "it is cool".'],
        ],
        'end' => 'Autumn is my favourite too!',
    ],
    'Visiting the school nurse' => [
        'turns' => [
            ['ai' => null, 'good' => 'I have a headache and I feel tired.', 'mistake' => 'I have headache and I feel tiring.', 'note_vi' => 'Bệnh thường dùng "a headache"; cảm thấy mệt là "tired".', 'note_en' => 'Say "a headache"; you feel "tired", not "tiring".'],
            ['ai' => 'I see. When did it start?', 'good' => 'It started this morning after breakfast.', 'mistake' => 'It start this morning after breakfast.', 'note_vi' => 'Quá khứ dùng "started".', 'note_en' => 'Use the past: "started".'],
            ['ai' => 'You should lie down and drink some water.', 'good' => 'OK. Thank you very much.', 'mistake' => 'OK. Thank you very.', 'note_vi' => 'Nói đủ "Thank you very much".', 'note_en' => 'Say "Thank you very much".'],
        ],
        'end' => 'You\'re welcome. I hope you feel better soon.',
    ],
    'Giving advice to a friend' => [
        'turns' => [
            ['ai' => null, 'good' => 'You should go to bed earlier.', 'mistake' => 'You should going to bed early more.', 'note_vi' => '"should" + động từ nguyên mẫu; "earlier".', 'note_en' => '"should" takes the base verb; say "earlier".'],
            ['ai' => 'But games are so much fun!', 'good' => 'You can play for one hour, but don\'t play at night.', 'mistake' => 'You can play in one hour, but not play at night.', 'note_vi' => 'Khoảng thời gian dùng "for one hour"; mệnh lệnh phủ định "don\'t play".', 'note_en' => 'Use "for one hour"; the negative order is "don\'t play".'],
            ['ai' => 'OK, I\'ll try. What else can I do?', 'good' => 'You should do more exercise and eat breakfast.', 'mistake' => 'You should do more exercises and eat the breakfast.', 'note_vi' => '"exercise" (vận động) không đếm được; bữa ăn không có "the".', 'note_en' => '"exercise" (activity) is uncountable; no "the" before a meal.'],
        ],
        'end' => 'Thanks. You\'re a good friend!',
    ],
    'Inviting a friend to a birthday party' => [
        'turns' => [
            ['ai' => null, 'good' => 'My birthday is on Saturday. Would you like to come to my party?', 'mistake' => 'My birthday is in Saturday. Would you like come to my party?', 'note_vi' => '"on Saturday"; "would you like to come".', 'note_en' => '"on Saturday"; "would you like to come".'],
            ['ai' => 'I\'d love to! What time does it start?', 'good' => 'It starts at four o\'clock in the afternoon.', 'mistake' => 'It starts at four o\'clock on the afternoon.', 'note_vi' => '"in the afternoon".', 'note_en' => 'Say "in the afternoon".'],
            ['ai' => 'Great. Should I bring anything?', 'good' => 'No, you don\'t need to bring anything. Just come!', 'mistake' => 'No, you not need bring anything. Just come!', 'note_vi' => '"you don\'t need to bring".', 'note_en' => 'Say "you don\'t need to bring".'],
        ],
        'end' => 'OK! See you on Saturday. Happy early birthday!',
    ],
    'Making weekend plans' => [
        'turns' => [
            ['ai' => null, 'good' => 'Sorry, I can\'t. I have an English class on Sunday morning.', 'mistake' => 'Sorry, I can\'t. I have a English class on Sunday morning.', 'note_vi' => 'Trước nguyên âm dùng "an": "an English class".', 'note_en' => 'Use "an" before a vowel sound: "an English class".'],
            ['ai' => 'Oh no. What about Sunday afternoon?', 'good' => 'Sunday afternoon is fine. What time shall we meet?', 'mistake' => 'Sunday afternoon is fine. What time we meet?', 'note_vi' => 'Câu hỏi cần trợ động từ: "What time shall we meet?".', 'note_en' => 'The question needs a helper verb: "What time shall we meet?".'],
            ['ai' => 'How about three o\'clock at the park gate?', 'good' => 'That sounds great. See you then!', 'mistake' => 'That sound great. See you then!', 'note_vi' => '"That sounds great".', 'note_en' => 'Say "That sounds great".'],
        ],
        'end' => 'See you on Sunday!',
    ],
    'Calling a friend\'s house' => [
        'turns' => [
            ['ai' => null, 'good' => 'Hello, this is Mai. Can I speak to Anna, please?', 'mistake' => 'Hello, I am Mai. Can I speak with Anna, please?', 'note_vi' => 'Trên điện thoại giới thiệu: "This is Mai".', 'note_en' => 'On the phone, say "This is Mai".'],
            ['ai' => 'I\'m sorry, Anna is out at the moment.', 'good' => 'Can I leave a message for her?', 'mistake' => 'Can I leave message to her?', 'note_vi' => '"leave a message for her".', 'note_en' => 'Say "leave a message for her".'],
            ['ai' => 'Of course. What\'s the message?', 'good' => 'Please tell her to call me back this evening.', 'mistake' => 'Please tell her call me back this evening.', 'note_vi' => '"tell someone to do something".', 'note_en' => 'Use "tell someone to do something".'],
        ],
        'end' => 'I\'ll tell her. Goodbye, Mai!',
    ],
    'Booking a table by phone' => [
        'turns' => [
            ['ai' => null, 'good' => 'I\'d like to book a table for four people, please.', 'mistake' => 'I\'d like book a table for four person, please.', 'note_vi' => '"I\'d like to book"; "four people".', 'note_en' => '"I\'d like to book"; "four people".'],
            ['ai' => 'Certainly. For which day and time?', 'good' => 'For Saturday evening at seven o\'clock.', 'mistake' => 'For Saturday evening in seven o\'clock.', 'note_vi' => 'Giờ cụ thể dùng "at".', 'note_en' => 'Use "at" with a clock time.'],
            ['ai' => 'Can I have your name, please?', 'good' => 'My name is Tuan. T-U-A-N.', 'mistake' => 'My name Tuan. T-U-A-N.', 'note_vi' => 'Cần "is": "My name is Tuan".', 'note_en' => 'Use "is": "My name is Tuan".'],
        ],
        'end' => 'Thank you, Tuan. See you on Saturday!',
    ],
];
