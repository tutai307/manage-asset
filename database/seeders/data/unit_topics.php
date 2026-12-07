<?php

/*
 * Speaking practice for every unit of Tiếng Anh 6–9 (Global Success): useful sentences and two
 * role-play situations per unit.
 *
 * Drafted with `php artisan curriculum:build-topic-seed`, written fresh from each unit's title
 * and focus — never copied from a textbook (ADR-0005). Shipped so that teachers do not generate
 * them unit by unit. Teachers edit or hide them on the unit page; the seeder never touches a
 * unit that already has a speaking pack.
 *
 * Key: "<grade>-<unit number>" => pack.
 */

return [
    '6-1' => [
        'description_vi' => 'Học sinh luyện tập nói về trường học, các môn học và đồ dùng học tập của mình.',
        'description_en' => 'Students practise talking about their school, subjects and school things.',
        'patterns' => [
            0 => [
                'english' => 'My new school is big and nice.',
                'vietnamese' => 'Trường mới của em rất lớn và đẹp.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'I have English on Monday and Wednesday.',
                'vietnamese' => 'Em có tiếng Anh vào thứ Hai và thứ Tư.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'My favourite subject is Maths.',
                'vietnamese' => 'Môn học yêu thích của em là Toán.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'I like my teachers. They are very kind.',
                'vietnamese' => 'Em thích các thầy cô. Họ rất tốt bụng.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Where is the library? It is on the second floor.',
                'vietnamese' => 'Thư viện ở đâu? Nó ở tầng hai.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Do you have a pencil case? Yes, I do.',
                'vietnamese' => 'Bạn có hộp bút không? Có, em có.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I need a notebook and a ruler for class.',
                'vietnamese' => 'Em cần một quyển vở và một cái thước cho tiết học.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'What do you think about your new school?',
                'vietnamese' => 'Bạn nghĩ gì về trường mới của em?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'My school has a big playground and a canteen.',
                'vietnamese' => 'Trường em có sân chơi rộng và một căn tin.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I am excited about my new school.',
                'vietnamese' => 'Em rất hào hứng về trường mới.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about your new school',
                'title_vi' => 'Nói về trường mới của em',
                'situation_vi' => 'Em vừa vào trường mới và gặp một bạn học sinh khác. Bạn ấy muốn biết em nghĩ gì về trường mới.',
                'situation_en' => 'You just started at a new school and meet another student. They want to know what you think about the new school.',
                'ai_role' => 'A new classmate',
                'student_role' => 'A student at the new school',
                'opening_line' => 'Hi! Is this your first day at this school? Do you like it?',
            ],
            1 => [
                'title_en' => 'Asking about school subjects and things',
                'title_vi' => 'Hỏi về các môn học và đồ dùng học tập',
                'situation_vi' => 'Em đang nói chuyện với một bạn về các môn học yêu thích và những thứ cần thiết cho trường học.',
                'situation_en' => 'You are talking with a friend about favourite subjects and things you need for school.',
                'ai_role' => 'Your friend',
                'student_role' => 'A student',
                'opening_line' => 'What is your favourite subject? And do you have all your school things ready?',
            ],
        ],
    ],
    '6-2' => [
        'description_vi' => 'Học sinh sẽ luyện tập mô tả các phòng trong nhà, đồ nội thất và vị trí của chúng.',
        'description_en' => 'Students will practise describing rooms in the house, furniture, and where things are located.',
        'patterns' => [
            0 => [
                'english' => 'My house has a living room, a kitchen, and three bedrooms.',
                'vietnamese' => 'Nhà tôi có một phòng khách, một bếp và ba phòng ngủ.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'There is a bed in my bedroom.',
                'vietnamese' => 'Có một cái giường trong phòng ngủ của tôi.',
                'note_vi' => 'Dùng \'There is\' cho danh từ số ít, \'There are\' cho danh từ số nhiều.',
            ],
            2 => [
                'english' => 'The sofa is in the living room.',
                'vietnamese' => 'Cái ghế sofa ở trong phòng khách.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'My desk is next to the window.',
                'vietnamese' => 'Cái bàn của tôi ở cạnh cửa sổ.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'There are two chairs at the dining table.',
                'vietnamese' => 'Có hai cái ghế ở bàn ăn.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'The kitchen is behind the living room.',
                'vietnamese' => 'Bếp ở phía sau phòng khách.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'My house is small but very nice.',
                'vietnamese' => 'Nhà tôi nhỏ nhưng rất đẹp.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'There is a picture on the wall.',
                'vietnamese' => 'Có một bức tranh trên tường.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'My wardrobe is in the corner of my bedroom.',
                'vietnamese' => 'Tủ quần áo của tôi ở góc phòng ngủ.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'The bathroom is between the two bedrooms.',
                'vietnamese' => 'Phòng tắm ở giữa hai phòng ngủ.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Showing Your Friend Around Your House',
                'title_vi' => 'Dẫn bạn tham quan nhà của em',
                'situation_vi' => 'Bạn của em đến thăm nhà lần đầu tiên. Em muốn cho bạn biết các phòng trong nhà và những đồ nội thất.',
                'situation_en' => 'Your friend is visiting your house for the first time. You want to show them the rooms and furniture.',
                'ai_role' => 'Your visiting friend',
                'student_role' => 'You (the house owner)',
                'opening_line' => 'Wow! Your house is nice. Can you tell me about it?',
            ],
            1 => [
                'title_en' => 'Describing Your Bedroom to Your Teacher',
                'title_vi' => 'Mô tả phòng ngủ của em cho giáo viên',
                'situation_vi' => 'Giáo viên yêu cầu em mô tả phòng ngủ của mình. Em cần nói về các đồ nội thất và vị trí của chúng.',
                'situation_en' => 'Your teacher asks you to describe your bedroom. You need to talk about the furniture and where things are.',
                'ai_role' => 'Your English teacher',
                'student_role' => 'You (the student)',
                'opening_line' => 'Tell me about your bedroom, please. What furniture do you have?',
            ],
        ],
    ],
    '6-3' => [
        'description_vi' => 'Học sinh luyện tập mô tả ngoại hình và tính cách của bạn bè.',
        'description_en' => 'Students practise describing what their friends look like and what they are like.',
        'patterns' => [
            0 => [
                'english' => 'My best friend is tall and has short black hair.',
                'vietnamese' => 'Bạn thân nhất của em cao và có mái tóc đen ngắn.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'She is kind and funny. Everyone likes her.',
                'vietnamese' => 'Cô ấy tốt bụng và hài hước. Mọi người đều thích cô ấy.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'He has big brown eyes and wears glasses.',
                'vietnamese' => 'Anh ấy có đôi mắt nâu to và đeo kính.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'My friend is very smart. She always helps me with homework.',
                'vietnamese' => 'Bạn của em rất thông minh. Cô ấy luôn giúp em làm bài tập.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'He is quiet but very friendly.',
                'vietnamese' => 'Anh ấy ít nói nhưng rất thân thiện.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'My friend has long curly hair and a beautiful smile.',
                'vietnamese' => 'Bạn của em có mái tóc dài xoăn và một nụ cười xinh đẹp.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'She is active and loves playing sports.',
                'vietnamese' => 'Cô ấy năng động và yêu thích chơi thể thao.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'My friend is short and has a round face.',
                'vietnamese' => 'Bạn của em thấp và có khuôn mặt tròn.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'He is honest and never tells lies.',
                'vietnamese' => 'Anh ấy thật thà và không bao giờ nói dối.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'My friend is creative. She draws beautiful pictures.',
                'vietnamese' => 'Bạn của em sáng tạo. Cô ấy vẽ những bức tranh rất đẹp.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Introducing your friend to a new student',
                'title_vi' => 'Giới thiệu bạn của em cho một học sinh mới',
                'situation_vi' => 'Một học sinh mới vừa chuyển đến lớp em. Em muốn giới thiệu bạn thân nhất của em cho bạn mới biết.',
                'situation_en' => 'A new student has just joined your class. You want to introduce your best friend to the new student.',
                'ai_role' => 'The new student',
                'student_role' => 'A student introducing their friend',
                'opening_line' => 'Hi! I\'m new here. Can you tell me about your friends?',
            ],
            1 => [
                'title_en' => 'Describing a friend to someone who doesn\'t know them',
                'title_vi' => 'Mô tả bạn cho người không biết bạn đó',
                'situation_vi' => 'Em đang nói chuyện với một người lớn (như ông bà hoặc người thân). Người đó muốn biết em có những bạn nào và bạn của em như thế nào.',
                'situation_en' => 'You are talking to an adult (like a grandparent or relative). They want to know about your friends and what they are like.',
                'ai_role' => 'A grandparent or relative',
                'student_role' => 'A student talking about their friends',
                'opening_line' => 'Tell me about your friends at school. What are they like?',
            ],
        ],
    ],
    '6-4' => [
        'description_vi' => 'Học sinh luyện tập cách hỏi đường và nói về nơi mình sống trong khu phố.',
        'description_en' => 'Students practise asking for directions and talking about where they live in their neighbourhood.',
        'patterns' => [
            0 => [
                'english' => 'Where do you live?',
                'vietnamese' => 'Bạn sống ở đâu?',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'I live on Tran Hung Dao Street.',
                'vietnamese' => 'Tôi sống trên đường Trần Hưng Đạo.',
                'note_vi' => 'Dùng \'on\' với tên đường phố',
            ],
            2 => [
                'english' => 'Is there a market near your house?',
                'vietnamese' => 'Có chợ gần nhà bạn không?',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Yes, there is a market next to my house.',
                'vietnamese' => 'Có, có một chợ bên cạnh nhà tôi.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'How do I get to the school?',
                'vietnamese' => 'Tôi đi đến trường như thế nào?',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Go straight and turn left at the corner.',
                'vietnamese' => 'Đi thẳng và rẽ trái ở góc đường.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'My neighbourhood is very quiet and clean.',
                'vietnamese' => 'Khu phố của tôi rất yên tĩnh và sạch sẽ.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'There are many shops and restaurants here.',
                'vietnamese' => 'Có nhiều cửa hàng và nhà hàng ở đây.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Can you help me find the post office?',
                'vietnamese' => 'Bạn có thể giúp tôi tìm bưu điện không?',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'It is between the bank and the library.',
                'vietnamese' => 'Nó ở giữa ngân hàng và thư viện.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'A new student asking for directions',
                'title_vi' => 'Học sinh mới hỏi đường',
                'situation_vi' => 'Một học sinh mới chuyển đến khu phố của bạn. Bạn gặp em ấy ở cổng trường và em ấy không biết đường về nhà.',
                'situation_en' => 'A new student has just moved to your neighbourhood. You meet them at the school gate and they don\'t know the way home.',
                'ai_role' => 'The new student',
                'student_role' => 'A helpful local student',
                'opening_line' => 'Excuse me, I\'m new here. Can you help me? Where is Nguyen Hue Street?',
            ],
            1 => [
                'title_en' => 'Talking about your neighbourhood',
                'title_vi' => 'Nói về khu phố của bạn',
                'situation_vi' => 'Bạn đang trò chuyện với một bạn từ khu phố khác. Bạn muốn kể cho bạn ấy về khu phố của mình.',
                'situation_en' => 'You are chatting with a friend from a different neighbourhood. You want to tell them about your neighbourhood.',
                'ai_role' => 'Your friend from another neighbourhood',
                'student_role' => 'You',
                'opening_line' => 'Tell me about your neighbourhood. What is it like?',
            ],
        ],
    ],
    '6-5' => [
        'description_vi' => 'Học sinh sẽ luyện tập giới thiệu các kỳ quan thiên nhiên ở Việt Nam và nói về những thứ cần mang theo khi đi du lịch.',
        'description_en' => 'Students will practise introducing natural wonders in Vietnam and talking about things to pack for a trip.',
        'patterns' => [
            0 => [
                'english' => 'Ha Long Bay is a beautiful natural wonder in northern Vietnam.',
                'vietnamese' => 'Vịnh Hạ Long là một kỳ quan thiên nhiên đẹp ở miền bắc Việt Nam.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'It has many limestone islands and caves.',
                'vietnamese' => 'Nó có nhiều đảo đá vôi và hang động.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'I need to pack a hat and sunscreen for the trip.',
                'vietnamese' => 'Tôi cần mang theo mũ và kem chống nắng cho chuyến đi.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Phong Nha-Ke Bang has the largest cave in Vietnam.',
                'vietnamese' => 'Phong Nha-Kẻ Bàng có hang động lớn nhất ở Việt Nam.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'What should I bring to the beach?',
                'vietnamese' => 'Tôi nên mang gì đến bãi biển?',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Don\'t forget your camera to take photos of the mountains.',
                'vietnamese' => 'Đừng quên máy ảnh để chụp ảnh những ngọn núi.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Sapa is famous for its beautiful rice terraces.',
                'vietnamese' => 'Sa Pa nổi tiếng vì những ruộng bậc thang đẹp.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'I will bring water and snacks for the hiking trip.',
                'vietnamese' => 'Tôi sẽ mang nước và đồ ăn nhẹ cho chuyến đi bộ đường dài.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Mekong Delta is a wonderful place to visit in summer.',
                'vietnamese' => 'Đồng bằng sông Cửu Long là một nơi tuyệt vời để thăm vào mùa hè.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'We need comfortable shoes and a backpack for this adventure.',
                'vietnamese' => 'Chúng ta cần giày thoải mái và ba lô cho cuộc phiêu lưu này.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Tour guide at Ha Long Bay',
                'title_vi' => 'Hướng dẫn viên du lịch ở Vịnh Hạ Long',
                'situation_vi' => 'Bạn là một hướng dẫn viên du lịch. Một học sinh đang hỏi về Vịnh Hạ Long và những thứ cần mang theo.',
                'situation_en' => 'You are a tour guide. A student is asking about Ha Long Bay and what to bring.',
                'ai_role' => 'Tour guide',
                'student_role' => 'Tourist',
                'opening_line' => 'Welcome to Ha Long Bay! This is one of the most beautiful natural wonders in Vietnam. What would you like to know?',
            ],
            1 => [
                'title_en' => 'Packing for a mountain trip',
                'title_vi' => 'Chuẩn bị hành lý cho chuyến đi núi',
                'situation_vi' => 'Bạn là một người bạn giúp đóng gói cho chuyến đi Sa Pa. Bạn gợi ý những thứ cần thiết để mang theo.',
                'situation_en' => 'You are a friend helping to pack for a trip to Sapa. You suggest necessary things to bring.',
                'ai_role' => 'Friend',
                'student_role' => 'Friend preparing for the trip',
                'opening_line' => 'Hi! Are you ready for our Sapa trip? Let me help you pack. Do you have a warm jacket?',
            ],
        ],
    ],
    '6-6' => [
        'description_vi' => 'Học sinh luyện tập nói về những tập tục Tết và những việc mọi người nên làm trong dịp Tết.',
        'description_en' => 'Students practise talking about Tet customs and what people should do during Tet.',
        'patterns' => [
            0 => [
                'english' => 'At Tet, we clean our house.',
                'vietnamese' => 'Vào dịp Tết, chúng ta lau dọn nhà cửa.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'We should buy new clothes for Tet.',
                'vietnamese' => 'Chúng ta nên mua quần áo mới cho Tết.',
                'note_vi' => 'Dùng \'should\' để nói về những việc nên làm',
            ],
            2 => [
                'english' => 'People decorate their homes with flowers and lights.',
                'vietnamese' => 'Mọi người trang trí nhà cửa bằng hoa và đèn.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'During Tet, families eat together and visit relatives.',
                'vietnamese' => 'Trong dịp Tết, gia đình ăn cơm chung và thăm người thân.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Children receive lucky money from their parents and grandparents.',
                'vietnamese' => 'Trẻ em nhận tiền lì xì từ bố mẹ và ông bà.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'We should wear red or yellow clothes because they bring good luck.',
                'vietnamese' => 'Chúng ta nên mặc quần áo màu đỏ hoặc vàng vì chúng mang lại may mắn.',
                'note_vi' => 'Màu đỏ và vàng là màu may mắn trong Tết Việt',
            ],
            6 => [
                'english' => 'On Tet Eve, we prepare special food like spring rolls and sticky rice cakes.',
                'vietnamese' => 'Vào tối giao thừa, chúng ta chuẩn bị những món ăn đặc biệt như nem rán và bánh chưng.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'We must not sweep the house on the first day of Tet.',
                'vietnamese' => 'Chúng ta không được quét nhà vào ngày đầu tiên của Tết.',
                'note_vi' => 'Đây là một tập tục quan trọng trong Tết Việt',
            ],
            8 => [
                'english' => 'People visit pagodas and temples to pray for a good year.',
                'vietnamese' => 'Mọi người đến chùa chiền để cầu nguyện cho một năm tốt lành.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Tet is a time when families come together and celebrate new beginnings.',
                'vietnamese' => 'Tết là thời gian gia đình sum vầy và ăn mừng sự khởi đầu mới.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Preparing for Tet at home',
                'title_vi' => 'Chuẩn bị cho Tết ở nhà',
                'situation_vi' => 'Bạn đang nói chuyện với mẹ về những việc cần làm để chuẩn bị cho Tết. Mẹ bạn đang hỏi bạn đã làm những gì chưa.',
                'situation_en' => 'You are talking to your mother about what needs to be done to prepare for Tet. Your mother is asking what you have already done.',
                'ai_role' => 'Your mother',
                'student_role' => 'A child helping prepare for Tet',
                'opening_line' => 'Hello! Have you cleaned your room yet? We need to prepare the house for Tet.',
            ],
            1 => [
                'title_en' => 'Talking about Tet customs with a friend',
                'title_vi' => 'Nói về tập tục Tết với bạn',
                'situation_vi' => 'Bạn đang nói chuyện với một bạn nước ngoài về những tập tục Tết của Việt Nam. Bạn giải thích những việc mọi người làm vào dịp Tết.',
                'situation_en' => 'You are talking to a foreign friend about Vietnamese Tet customs. You explain what people do during Tet.',
                'ai_role' => 'A foreign friend',
                'student_role' => 'A Vietnamese student',
                'opening_line' => 'What do people do during Tet in Vietnam? I want to learn about your traditions.',
            ],
        ],
    ],
    '6-7' => [
        'description_vi' => 'Học sinh luyện tập nói về các chương trình truyền hình yêu thích và thói quen xem tivi của mình.',
        'description_en' => 'Students practise talking about their favourite TV programmes and their viewing habits.',
        'patterns' => [
            0 => [
                'english' => 'What is your favourite TV programme?',
                'vietnamese' => 'Chương trình truyền hình yêu thích của bạn là gì?',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'My favourite programme is cartoons.',
                'vietnamese' => 'Chương trình yêu thích của tôi là phim hoạt hình.',
                'note_vi' => 'Dùng \'My favourite\' để nói về thứ mình thích nhất',
            ],
            2 => [
                'english' => 'I watch TV every evening.',
                'vietnamese' => 'Tôi xem tivi mỗi tối.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'How often do you watch television?',
                'vietnamese' => 'Bạn xem tivi bao lâu một lần?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I watch it three times a week.',
                'vietnamese' => 'Tôi xem nó ba lần một tuần.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Do you like sports programmes?',
                'vietnamese' => 'Bạn có thích các chương trình thể thao không?',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Yes, I like football matches on TV.',
                'vietnamese' => 'Có, tôi thích các trận bóng đá trên tivi.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'What time do you usually watch TV?',
                'vietnamese' => 'Bạn thường xem tivi lúc mấy giờ?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I watch TV after dinner at 7 o\'clock.',
                'vietnamese' => 'Tôi xem tivi sau bữa tối lúc 7 giờ.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'My family watches the news together.',
                'vietnamese' => 'Gia đình tôi xem tin tức cùng nhau.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about favourite programmes at school',
                'title_vi' => 'Nói về chương trình yêu thích ở trường',
                'situation_vi' => 'Bạn và bạn cùng lớp đang nói chuyện về những chương trình truyền hình mà các bạn thích xem. Cả hai đều muốn biết chương trình yêu thích của nhau là gì.',
                'situation_en' => 'You and your classmate are talking about TV programmes you like to watch. You both want to know what each other\'s favourite programme is.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A student',
                'opening_line' => 'Hi! Do you watch television? What is your favourite programme?',
            ],
            1 => [
                'title_en' => 'Discussing viewing habits with a friend',
                'title_vi' => 'Thảo luận thói quen xem tivi với bạn',
                'situation_vi' => 'Bạn gặp một người bạn mới và muốn biết bạn ấy xem tivi bao lâu một lần và thích xem chương trình gì. Bạn cũng muốn kể cho bạn ấy nghe về thói quen xem tivi của mình.',
                'situation_en' => 'You meet a new friend and want to know how often they watch TV and what programmes they like. You also want to tell them about your own viewing habits.',
                'ai_role' => 'A new friend',
                'student_role' => 'A student',
                'opening_line' => 'How often do you watch television? I watch it almost every day!',
            ],
        ],
    ],
    '6-8' => [
        'description_vi' => 'Học sinh luyện tập nói về những môn thể thao yêu thích và cách giữ sức khỏe.',
        'description_en' => 'Students practise talking about favourite sports and ways to stay healthy.',
        'patterns' => [
            0 => [
                'english' => 'What is your favourite sport?',
                'vietnamese' => 'Môn thể thao yêu thích của bạn là gì?',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'My favourite sport is badminton.',
                'vietnamese' => 'Môn thể thao yêu thích của tôi là cầu lông.',
                'note_vi' => 'Dùng \'is\' với danh từ đếm được số ít.',
            ],
            2 => [
                'english' => 'I play football three times a week.',
                'vietnamese' => 'Tôi chơi bóng đá ba lần một tuần.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Do you like swimming?',
                'vietnamese' => 'Bạn có thích bơi không?',
                'note_vi' => 'Dùng \'Do you like\' + V-ing để hỏi về sở thích.',
            ],
            4 => [
                'english' => 'Yes, I do. Swimming is fun.',
                'vietnamese' => 'Có, tôi thích. Bơi rất vui.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'I go jogging every morning to stay fit.',
                'vietnamese' => 'Tôi chạy bộ mỗi sáng để giữ sức khỏe.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Playing sports is good for your health.',
                'vietnamese' => 'Chơi thể thao tốt cho sức khỏe của bạn.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'I like table tennis because it is exciting.',
                'vietnamese' => 'Tôi thích bóng bàn vì nó rất thú vị.',
                'note_vi' => 'Dùng \'because\' để giải thích lý do.',
            ],
            8 => [
                'english' => 'How often do you exercise?',
                'vietnamese' => 'Bạn tập thể dục bao lâu một lần?',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I exercise four times a week to keep healthy.',
                'vietnamese' => 'Tôi tập thể dục bốn lần một tuần để giữ khỏe.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Asking about favourite sports',
                'title_vi' => 'Hỏi về môn thể thao yêu thích',
                'situation_vi' => 'Bạn và bạn cùng lớp đang nói chuyện ở sân trường. Bạn muốn biết bạn ấy thích chơi môn thể thao nào.',
                'situation_en' => 'You and a classmate are talking at school. You want to know what sport your friend likes to play.',
                'ai_role' => 'Your classmate',
                'student_role' => 'You',
                'opening_line' => 'Hi! Do you like sports?',
            ],
            1 => [
                'title_en' => 'Talking about staying fit',
                'title_vi' => 'Nói về cách giữ sức khỏe',
                'situation_vi' => 'Bạn đang nói chuyện với một người bạn về cách tập thể dục. Bạn muốn chia sẻ những hoạt động giữ sức khỏe của mình.',
                'situation_en' => 'You are talking to a friend about exercise. You want to share how you stay healthy.',
                'ai_role' => 'Your friend',
                'student_role' => 'You',
                'opening_line' => 'How do you keep fit? Do you play any sports?',
            ],
        ],
    ],
    '6-9' => [
        'description_vi' => 'Học sinh luyện tập mô tả các thành phố và so sánh những nơi khác nhau trên thế giới.',
        'description_en' => 'Students practise describing cities and comparing different places around the world.',
        'patterns' => [
            0 => [
                'english' => 'Paris is a big city in France.',
                'vietnamese' => 'Paris là một thành phố lớn ở Pháp.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'Tokyo is more crowded than Da Nang.',
                'vietnamese' => 'Tokyo đông đúc hơn Đà Nẵng.',
                'note_vi' => 'Dùng \'more + tính từ + than\' để so sánh hai thành phố.',
            ],
            2 => [
                'english' => 'New York has many tall buildings.',
                'vietnamese' => 'New York có nhiều tòa nhà cao.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'London is famous for its old castles.',
                'vietnamese' => 'London nổi tiếng vì những lâu đài cổ của nó.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Which city is the most beautiful?',
                'vietnamese' => 'Thành phố nào là đẹp nhất?',
                'note_vi' => 'Dùng \'the most + tính từ\' để hỏi về so sánh cao nhất.',
            ],
            5 => [
                'english' => 'Bangkok is hotter than Hanoi.',
                'vietnamese' => 'Bangkok nóng hơn Hà Nội.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I like Sydney because it has beautiful beaches.',
                'vietnamese' => 'Tôi thích Sydney vì nó có những bãi biển đẹp.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Rome is an ancient city with many museums.',
                'vietnamese' => 'Rome là một thành phố cổ xưa với nhiều bảo tàng.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Dubai is less quiet than Hoi An.',
                'vietnamese' => 'Dubai ít yên tĩnh hơn Hội An.',
                'note_vi' => 'Dùng \'less + tính từ + than\' để so sánh âm tính.',
            ],
            9 => [
                'english' => 'What is the capital city of Australia?',
                'vietnamese' => 'Thủ đô của Úc là thành phố nào?',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about your favourite city',
                'title_vi' => 'Nói về thành phố yêu thích của bạn',
                'situation_vi' => 'Bạn đang nói chuyện với một bạn học về thành phố mà bạn muốn đi thăm. Bạn muốn mô tả nó và giải thích tại sao bạn thích nó.',
                'situation_en' => 'You are talking to a classmate about a city you want to visit. You want to describe it and explain why you like it.',
                'ai_role' => 'A curious classmate',
                'student_role' => 'A student who loves a certain city',
                'opening_line' => 'I heard you like Paris. Can you tell me about it?',
            ],
            1 => [
                'title_en' => 'Comparing two cities',
                'title_vi' => 'So sánh hai thành phố',
                'situation_vi' => 'Bạn đang làm bài tập so sánh hai thành phố khác nhau. Một người bạn hỏi bạn về sự khác biệt giữa chúng.',
                'situation_en' => 'You are doing homework comparing two different cities. A friend asks you about the differences between them.',
                'ai_role' => 'A friend asking for help',
                'student_role' => 'A student comparing cities',
                'opening_line' => 'Which city is bigger, Ho Chi Minh City or Hanoi?',
            ],
        ],
    ],
    '6-10' => [
        'description_vi' => 'Học sinh luyện tập dự đoán về những ngôi nhà trong tương lai bằng cách sử dụng \'will\' và mô tả các tính năng hiện đại.',
        'description_en' => 'Students practise making predictions about future homes using \'will\' and describing modern features.',
        'patterns' => [
            0 => [
                'english' => 'In the future, houses will have solar panels on the roof.',
                'vietnamese' => 'Trong tương lai, những ngôi nhà sẽ có tấm pin mặt trời trên mái nhà.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'I think future homes will be very smart and automatic.',
                'vietnamese' => 'Tôi nghĩ rằng những ngôi nhà tương lai sẽ rất thông minh và tự động.',
                'note_vi' => 'Dùng \'I think\' để bày tỏ dự đoán cá nhân',
            ],
            2 => [
                'english' => 'Future houses will not need much electricity from the grid.',
                'vietnamese' => 'Những ngôi nhà tương lai sẽ không cần nhiều điện từ lưới điện.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'There will be robots to help with cleaning and cooking.',
                'vietnamese' => 'Sẽ có những con robot để giúp dọn dẹp và nấu ăn.',
                'note_vi' => 'Dùng \'There will be\' để nói về sự tồn tại của vật',
            ],
            4 => [
                'english' => 'The walls will change colour when you want.',
                'vietnamese' => 'Những bức tường sẽ thay đổi màu sắc khi bạn muốn.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Do you think future homes will have gardens inside?',
                'vietnamese' => 'Bạn có nghĩ rằng những ngôi nhà tương lai sẽ có vườn bên trong không?',
                'note_vi' => 'Đặt câu hỏi về dự đoán tương lai',
            ],
            6 => [
                'english' => 'Future kitchens will prepare food very quickly.',
                'vietnamese' => 'Những bếp tương lai sẽ chuẩn bị thức ăn rất nhanh.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'I believe houses will use water from the rain.',
                'vietnamese' => 'Tôi tin rằng những ngôi nhà sẽ sử dụng nước từ mưa.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Future homes will be more comfortable and eco-friendly.',
                'vietnamese' => 'Những ngôi nhà tương lai sẽ thoải mái hơn và thân thiện với môi trường.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Will future houses need air conditioning?',
                'vietnamese' => 'Những ngôi nhà tương lai có cần máy điều hòa không?',
                'note_vi' => 'Câu hỏi với \'will\' ở đầu',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about your dream future home',
                'title_vi' => 'Nói về ngôi nhà tương lai trong mơ của bạn',
                'situation_vi' => 'Bạn và một người bạn đang nói chuyện về những ngôi nhà trong tương lai. Bạn muốn mô tả ngôi nhà mơ ước của mình.',
                'situation_en' => 'You and a friend are talking about future homes. You want to describe your dream house.',
                'ai_role' => 'Your friend',
                'student_role' => 'A student describing their future home',
                'opening_line' => 'What do you think your future house will look like?',
            ],
            1 => [
                'title_en' => 'Visiting a futuristic home exhibition',
                'title_vi' => 'Tham quan triển lãm nhà tương lai',
                'situation_vi' => 'Bạn đang tham quan một triển lãm về những ngôi nhà tương lai ở Hà Nội. Một nhân viên triển lãm giới thiệu cho bạn về các tính năng đặc biệt.',
                'situation_en' => 'You are visiting a future homes exhibition in Hanoi. An exhibition worker is showing you special features.',
                'ai_role' => 'Exhibition worker',
                'student_role' => 'A visitor asking questions',
                'opening_line' => 'Welcome! Do you want to know about the smart features in this future home?',
            ],
        ],
    ],
    '6-11' => [
        'description_vi' => 'Học sinh thực hành nói về những cách hàng ngày để bảo vệ môi trường.',
        'description_en' => 'Students practise talking about everyday ways to protect the environment.',
        'patterns' => [
            0 => [
                'english' => 'I turn off the lights when I leave the room.',
                'vietnamese' => 'Tôi tắt đèn khi rời khỏi phòng.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'We should use less plastic.',
                'vietnamese' => 'Chúng ta nên sử dụng ít nhựa hơn.',
                'note_vi' => 'Dùng \'should\' để đưa ra lời khuyên',
            ],
            2 => [
                'english' => 'Do you recycle your rubbish?',
                'vietnamese' => 'Bạn có tái chế rác của mình không?',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'I help my family plant trees in the garden.',
                'vietnamese' => 'Tôi giúp gia đình trồng cây trong vườn.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'We walk to school instead of taking the car.',
                'vietnamese' => 'Chúng tôi đi bộ đến trường thay vì đi ô tô.',
                'note_vi' => 'Dùng \'instead of\' để so sánh hai hành động',
            ],
            5 => [
                'english' => 'It is important to save water.',
                'vietnamese' => 'Tiết kiệm nước là điều quan trọng.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I use a reusable bag when I go shopping.',
                'vietnamese' => 'Tôi dùng túi tái sử dụng khi đi mua sắm.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'My school has a clean-up day every month.',
                'vietnamese' => 'Trường tôi có ngày dọn dẹp mỗi tháng.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Can you help me pick up litter in the park?',
                'vietnamese' => 'Bạn có thể giúp tôi nhặt rác trong công viên không?',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'We should not throw rubbish into the river.',
                'vietnamese' => 'Chúng ta không nên vứt rác vào sông.',
                'note_vi' => 'Dùng \'should not\' để nói điều không nên làm',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about green habits at home',
                'title_vi' => 'Nói về thói quen xanh ở nhà',
                'situation_vi' => 'Bạn và một người bạn đang nói chuyện về những việc bạn làm để bảo vệ môi trường ở nhà. Bạn muốn chia sẻ những thói quen tốt của mình.',
                'situation_en' => 'You and a friend are talking about what you do to protect the environment at home. You want to share your good habits.',
                'ai_role' => 'Your friend',
                'student_role' => 'You',
                'opening_line' => 'Hi! What do you do to help the environment at home?',
            ],
            1 => [
                'title_en' => 'Planning a school clean-up activity',
                'title_vi' => 'Lên kế hoạch cho hoạt động dọn dẹp trường',
                'situation_vi' => 'Bạn và bạn của bạn đang lên kế hoạch cho một hoạt động dọn dẹp trường. Bạn thảo luận về nơi cần dọn dẹp và cách giúp đỡ.',
                'situation_en' => 'You and your friend are planning a school clean-up activity. You discuss where needs cleaning and how to help.',
                'ai_role' => 'Your classmate',
                'student_role' => 'You',
                'opening_line' => 'Our school is organizing a clean-up day next week. Do you want to join us?',
            ],
        ],
    ],
    '6-12' => [
        'description_vi' => 'Học sinh luyện tập nói về những gì robot có thể và không thể làm được.',
        'description_en' => 'Students practise talking about what robots can and cannot do.',
        'patterns' => [
            0 => [
                'english' => 'Robots can clean the house.',
                'vietnamese' => 'Robot có thể dọn dẹp nhà cửa.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'Robots cannot cook delicious food.',
                'vietnamese' => 'Robot không thể nấu ăn ngon.',
                'note_vi' => 'Dùng \'cannot\' hoặc \'can\'t\' để nói điều robot không làm được.',
            ],
            2 => [
                'english' => 'Can robots play football?',
                'vietnamese' => 'Robot có thể chơi bóng đá không?',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Yes, robots can do that. They can help us.',
                'vietnamese' => 'Có, robot có thể làm được. Chúng có thể giúp chúng ta.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'No, robots cannot do that. It is too difficult.',
                'vietnamese' => 'Không, robot không thể làm được. Nó quá khó.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'What can robots do?',
                'vietnamese' => 'Robot có thể làm gì?',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Robots can carry heavy things.',
                'vietnamese' => 'Robot có thể mang những thứ nặng.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Robots cannot feel happy or sad.',
                'vietnamese' => 'Robot không thể cảm thấy vui hay buồn.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'A robot can work 24 hours every day.',
                'vietnamese' => 'Một robot có thể làm việc 24 giờ mỗi ngày.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Can a robot be your friend?',
                'vietnamese' => 'Robot có thể là bạn của bạn không?',
                'note_vi' => 'Đây là câu hỏi thú vị để thảo luận về khả năng của robot.',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Robot abilities at home',
                'title_vi' => 'Khả năng của robot ở nhà',
                'situation_vi' => 'Bạn và bạn đang nói chuyện về một robot mới có thể giúp việc nhà. Bạn muốn biết robot có thể làm những gì.',
                'situation_en' => 'You and a friend are talking about a new robot that can help with housework. You want to know what it can do.',
                'ai_role' => 'Your friend who knows about the robot',
                'student_role' => 'You, asking about the robot\'s abilities',
                'opening_line' => 'I have a robot at home. Do you want to know what it can do?',
            ],
            1 => [
                'title_en' => 'What robots cannot do',
                'title_vi' => 'Những gì robot không thể làm',
                'situation_vi' => 'Bạn đang nói với một bạn về những giới hạn của robot. Bạn giải thích rằng robot rất hữu ích nhưng vẫn có những việc nó không thể làm.',
                'situation_en' => 'You are talking to a friend about the limits of robots. You explain that robots are useful but still cannot do some things.',
                'ai_role' => 'Your friend asking about robot limitations',
                'student_role' => 'You, explaining what robots cannot do',
                'opening_line' => 'I think robots can do everything. Is that true?',
            ],
        ],
    ],
    '7-1' => [
        'description_vi' => 'Học sinh sẽ luyện tập nói về sở thích của mình và giải thích lý do tại sao mình thích những hoạt động đó.',
        'description_en' => 'Students will practise talking about their hobbies and explaining why they enjoy them.',
        'patterns' => [
            0 => [
                'english' => 'My hobby is playing football.',
                'vietnamese' => 'Sở thích của tôi là chơi bóng đá.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'I like drawing because it is fun.',
                'vietnamese' => 'Tôi thích vẽ vì nó vui vẻ.',
                'note_vi' => 'Dùng \'because\' để giải thích lý do.',
            ],
            2 => [
                'english' => 'I enjoy reading books in my free time.',
                'vietnamese' => 'Tôi thích đọc sách vào thời gian rảnh rỗi của mình.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'What is your hobby?',
                'vietnamese' => 'Sở thích của bạn là gì?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I do this hobby three times a week.',
                'vietnamese' => 'Tôi làm sở thích này ba lần một tuần.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'My hobby helps me relax after school.',
                'vietnamese' => 'Sở thích của tôi giúp tôi thư giãn sau giờ học.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I started this hobby last year.',
                'vietnamese' => 'Tôi bắt đầu sở thích này năm ngoái.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Do you like playing video games?',
                'vietnamese' => 'Bạn có thích chơi trò chơi điện tử không?',
                'note_vi' => 'Câu hỏi Yes/No dùng \'Do you like...?\'',
            ],
            8 => [
                'english' => 'I spend two hours on my hobby every day.',
                'vietnamese' => 'Tôi dành hai giờ cho sở thích của tôi mỗi ngày.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'My friends and I play badminton together.',
                'vietnamese' => 'Tôi và bạn bè chơi cầu lông cùng nhau.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Chatting about hobbies at break time',
                'title_vi' => 'Trò chuyện về sở thích vào giờ ra chơi',
                'situation_vi' => 'Bạn và một bạn cùng lớp đang ngồi ở sân trường vào giờ ra chơi. Bạn muốn hỏi bạn ấy về sở thích của họ.',
                'situation_en' => 'You and a classmate are sitting in the school yard during break time. You want to ask your friend about their hobby.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A student asking about hobbies',
                'opening_line' => 'Hi! What do you like to do in your free time?',
            ],
            1 => [
                'title_en' => 'Telling a new friend about your hobby',
                'title_vi' => 'Kể cho bạn mới về sở thích của bạn',
                'situation_vi' => 'Một học sinh mới vừa chuyển đến lớp của bạn. Bạn muốn giới thiệu sở thích của mình cho bạn ấy biết.',
                'situation_en' => 'A new student has just joined your class. You want to tell them about your hobby.',
                'ai_role' => 'The new student',
                'student_role' => 'A student introducing your hobby',
                'opening_line' => 'Hello! I\'m new here. Do you have any hobbies?',
            ],
        ],
    ],
    '7-2' => [
        'description_vi' => 'Học sinh luyện tập nói về các thói quen lành mạnh và vấn đề sức khoẻ trong cuộc sống hàng ngày.',
        'description_en' => 'Students practise talking about healthy habits and health problems in daily life.',
        'patterns' => [
            0 => [
                'english' => 'I eat vegetables every day to stay healthy.',
                'vietnamese' => 'Tôi ăn rau mỗi ngày để giữ sức khoẻ.',
                'note_vi' => 'Dùng \'để\' để nói mục đích của hành động',
            ],
            1 => [
                'english' => 'I have a headache and I feel tired.',
                'vietnamese' => 'Tôi bị đau đầu và cảm thấy mệt.',
                'note_vi' => 'Dùng \'bị\' khi nói về vấn đề sức khoẻ',
            ],
            2 => [
                'english' => 'I should drink more water and sleep 8 hours.',
                'vietnamese' => 'Tôi nên uống nhiều nước và ngủ 8 tiếng.',
                'note_vi' => 'Dùng \'nên\' để đưa ra lời khuyên',
            ],
            3 => [
                'english' => 'Do you exercise three times a week?',
                'vietnamese' => 'Bạn có tập thể dục ba lần một tuần không?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I don\'t like fast food because it\'s not good for my health.',
                'vietnamese' => 'Tôi không thích đồ ăn nhanh vì nó không tốt cho sức khoẻ của tôi.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'My stomach hurts. I think I ate too much.',
                'vietnamese' => 'Bụng tôi đau. Tôi nghĩ tôi ăn quá nhiều.',
                'note_vi' => 'Dùng \'bụng đau\' thay vì \'đau bụng\' trong tiếng Việt tự nhiên',
            ],
            6 => [
                'english' => 'I play badminton to keep fit and have fun.',
                'vietnamese' => 'Tôi chơi cầu lông để giữ dáng và vui vẻ.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'What should I do when I have a cold?',
                'vietnamese' => 'Tôi nên làm gì khi bị cảm lạnh?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I feel better now after resting for two hours.',
                'vietnamese' => 'Tôi cảm thấy tốt hơn rồi sau khi nghỉ ngơi hai tiếng.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Eating fruit and vegetables helps me stay strong.',
                'vietnamese' => 'Ăn trái cây và rau giúp tôi khỏe mạnh.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'At the school health clinic',
                'title_vi' => 'Ở phòng y tế của trường',
                'situation_vi' => 'Bạn đến phòng y tế vì bạn cảm thấy không khoẻ. Y tá hỏi bạn về các triệu chứng và lời khuyên để khỏe lại.',
                'situation_en' => 'You go to the school health clinic because you don\'t feel well. The nurse asks about your symptoms and gives advice to feel better.',
                'ai_role' => 'School nurse',
                'student_role' => 'Student who is not feeling well',
                'opening_line' => 'Hello! What\'s wrong with you today?',
            ],
            1 => [
                'title_en' => 'Talking with a friend about healthy habits',
                'title_vi' => 'Nói chuyện với bạn về thói quen lành mạnh',
                'situation_vi' => 'Bạn và một người bạn thảo luận về cách sống khoẻ mạnh. Bạn chia sẻ những thói quen tốt của bạn và hỏi bạn ấy làm gì để giữ sức khoẻ.',
                'situation_en' => 'You and a friend discuss how to live healthily. You share your good habits and ask what your friend does to stay healthy.',
                'ai_role' => 'Your classmate',
                'student_role' => 'Student talking about healthy living',
                'opening_line' => 'I want to be healthier. What do you do to stay fit?',
            ],
        ],
    ],
    '7-3' => [
        'description_vi' => 'Học sinh luyện tập nói về các hoạt động tình nguyện và cách giúp đỡ cộng đồng.',
        'description_en' => 'Students practise talking about volunteering activities and ways to help the community.',
        'patterns' => [
            0 => [
                'english' => 'I volunteer at the community centre every Saturday.',
                'vietnamese' => 'Tôi tình nguyện tại trung tâm cộng đồng mỗi thứ bảy.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'We clean up the park to help our neighbourhood.',
                'vietnamese' => 'Chúng tôi dọn sạch công viên để giúp khu phố của mình.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'My friends and I collect rubbish from the streets.',
                'vietnamese' => 'Tôi và các bạn của tôi thu gom rác trên đường phố.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Do you want to join our community service project?',
                'vietnamese' => 'Bạn có muốn tham gia dự án hoạt động vì cộng đồng của chúng tôi không?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'We help elderly people carry their shopping bags.',
                'vietnamese' => 'Chúng tôi giúp người cao tuổi mang túi đồ mua sắm.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Last month, we planted trees in the local area.',
                'vietnamese' => 'Tháng trước, chúng tôi trồng cây ở khu vực địa phương.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Community service is important for everyone.',
                'vietnamese' => 'Hoạt động vì cộng đồng rất quan trọng đối với mọi người.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'How often do you do volunteer work?',
                'vietnamese' => 'Bạn làm việc tình nguyện bao lâu một lần?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'We teach children at the local school to read.',
                'vietnamese' => 'Chúng tôi dạy trẻ em ở trường địa phương cách đọc sách.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Volunteering makes me feel happy and useful.',
                'vietnamese' => 'Làm tình nguyện làm cho tôi cảm thấy vui vẻ và hữu ích.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Inviting a friend to volunteer',
                'title_vi' => 'Mời bạn tham gia hoạt động tình nguyện',
                'situation_vi' => 'Bạn muốn mời bạn của mình tham gia dự án dọn dẹp công viên vào cuối tuần. Bạn nói cho bạn biết về hoạt động này và hỏi xem bạn có muốn tham gia không.',
                'situation_en' => 'You want to invite your friend to join a park clean-up project this weekend. You tell your friend about the activity and ask if they want to join.',
                'ai_role' => 'Your friend',
                'student_role' => 'A volunteer organizer',
                'opening_line' => 'Hi! What are you doing this Saturday?',
            ],
            1 => [
                'title_en' => 'Talking about community service experience',
                'title_vi' => 'Nói về kinh nghiệm hoạt động vì cộng đồng',
                'situation_vi' => 'Một người lớn hỏi bạn về những gì bạn làm để giúp đỡ cộng đồng. Bạn kể cho họ nghe về các hoạt động tình nguyện của bạn và tại sao bạn thích làm điều đó.',
                'situation_en' => 'An adult asks you about what you do to help your community. You tell them about your volunteer activities and why you like doing it.',
                'ai_role' => 'A community leader',
                'student_role' => 'A young volunteer',
                'opening_line' => 'I heard you do volunteer work. Can you tell me about it?',
            ],
        ],
    ],
    '7-4' => [
        'description_vi' => 'Học sinh luyện tập nói về nhạc, nhạc cụ và nghệ sĩ mà em yêu thích.',
        'description_en' => 'Students practise talking about music, instruments and artists they like.',
        'patterns' => [
            0 => [
                'english' => 'I like pop music because it is fun and easy to listen to.',
                'vietnamese' => 'Tôi thích nhạc pop vì nó vui vẻ và dễ nghe.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'My favourite artist is Sơn Tùng M-TP. He sings very well.',
                'vietnamese' => 'Nghệ sĩ yêu thích của tôi là Sơn Tùng M-TP. Anh ấy hát rất hay.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'Can you play the guitar? Yes, I can play a little bit.',
                'vietnamese' => 'Bạn có thể chơi đàn guitar không? Vâng, tôi có thể chơi một chút.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'What instrument do you want to learn? I want to learn the piano.',
                'vietnamese' => 'Bạn muốn học nhạc cụ nào? Tôi muốn học đàn piano.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Do you like traditional Vietnamese music? Yes, I do. It is very beautiful.',
                'vietnamese' => 'Bạn có thích nhạc truyền thống Việt Nam không? Vâng, tôi thích. Nó rất đẹp.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'I play the drums in my school band. It is so cool!',
                'vietnamese' => 'Tôi chơi trống trong ban nhạc của trường. Nó rất tuyệt vời!',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'How often do you listen to music? I listen to music every day.',
                'vietnamese' => 'Bạn nghe nhạc bao lâu một lần? Tôi nghe nhạc mỗi ngày.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'This song is very popular in Vietnam right now.',
                'vietnamese' => 'Bài hát này rất nổi tiếng ở Việt Nam bây giờ.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I think drawing and painting are also forms of art.',
                'vietnamese' => 'Tôi nghĩ vẽ và sơn cũng là những hình thức nghệ thuật.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Would you like to go to a concert with me next week?',
                'vietnamese' => 'Bạn có muốn đi xem buổi hòa nhạc với tôi tuần tới không?',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about favourite music at school',
                'title_vi' => 'Nói về nhạc yêu thích ở trường',
                'situation_vi' => 'Bạn và bạn cùng lớp đang nói chuyện trong giờ ra chơi. Các bạn muốn biết nhạc và nghệ sĩ yêu thích của nhau.',
                'situation_en' => 'You and your classmate are talking during break time. You want to know about each other\'s favourite music and artists.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A student who likes music',
                'opening_line' => 'Hey! What kind of music do you like? I really like K-pop.',
            ],
            1 => [
                'title_en' => 'Asking about learning an instrument',
                'title_vi' => 'Hỏi về học nhạc cụ',
                'situation_vi' => 'Bạn gặp một bạn mới ở lớp. Bạn thấy bạn ấy mang một cái hộp đàn guitar. Bạn muốn hỏi bạn ấy về nó.',
                'situation_en' => 'You meet a new student in your class. You see they are carrying a guitar case. You want to ask them about it.',
                'ai_role' => 'A new student who plays guitar',
                'student_role' => 'A curious classmate',
                'opening_line' => 'Is that a guitar? Do you play music?',
            ],
        ],
    ],
    '7-5' => [
        'description_vi' => 'Học sinh luyện tập cách gọi món ăn, mô tả các món ăn và nói về cách nấu ăn.',
        'description_en' => 'Students practise ordering food, describing dishes, and talking about cooking.',
        'patterns' => [
            0 => [
                'english' => 'Can I have a bowl of pho, please?',
                'vietnamese' => 'Cho tôi một tô phở được không?',
                'note_vi' => 'Dùng \'Can I have\' để gọi món lịch sự',
            ],
            1 => [
                'english' => 'What do you recommend?',
                'vietnamese' => 'Bạn gợi ý cái gì cho tôi?',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'This dish has chicken and vegetables.',
                'vietnamese' => 'Món này có gà và rau.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'How much is a glass of orange juice?',
                'vietnamese' => 'Một ly nước cam bao nhiêu tiền?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I like spicy food.',
                'vietnamese' => 'Tôi thích đồ ăn cay.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'My mother cooks rice and fish every day.',
                'vietnamese' => 'Mẹ tôi nấu cơm và cá mỗi ngày.',
                'note_vi' => 'Dùng \'cooks\' để nói về thói quen nấu ăn',
            ],
            6 => [
                'english' => 'Do you eat meat or are you vegetarian?',
                'vietnamese' => 'Bạn ăn thịt hay bạn là người ăn chay?',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'That costs 50,000 dong.',
                'vietnamese' => 'Cái đó giá 50.000 đồng.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'The soup is hot and delicious.',
                'vietnamese' => 'Canh nóng và ngon.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I\'m hungry. Let\'s eat something.',
                'vietnamese' => 'Tôi đói. Chúng ta ăn cái gì đi.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'At a small restaurant',
                'title_vi' => 'Ở một quán ăn nhỏ',
                'situation_vi' => 'Bạn vào một quán cơm bình dân ở Hà Nội. Người phục vụ hỏi bạn muốn ăn gì.',
                'situation_en' => 'You go into a small rice restaurant in Hanoi. The server asks what you want to eat.',
                'ai_role' => 'Restaurant server',
                'student_role' => 'Customer',
                'opening_line' => 'Welcome! What would you like to eat today?',
            ],
            1 => [
                'title_en' => 'Talking about cooking at home',
                'title_vi' => 'Nói về nấu ăn ở nhà',
                'situation_vi' => 'Bạn và bạn của bạn nói chuyện về những món ăn yêu thích. Bạn bè bạn hỏi ai nấu ăn ở nhà bạn.',
                'situation_en' => 'You and your friend talk about favourite foods. Your friend asks who cooks at your home.',
                'ai_role' => 'Your friend',
                'student_role' => 'You',
                'opening_line' => 'What\'s your favourite food? Does your mother cook it?',
            ],
        ],
    ],
    '7-6' => [
        'description_vi' => 'Học sinh luyện tập so sánh các trường học ở những đất nước khác nhau bằng tiếng Anh.',
        'description_en' => 'Students practise comparing schools in different countries in English.',
        'patterns' => [
            0 => [
                'english' => 'My school is bigger than your school.',
                'vietnamese' => 'Trường của tôi lớn hơn trường của bạn.',
                'note_vi' => 'Dùng \'bigger than\' để so sánh tính chất của hai trường',
            ],
            1 => [
                'english' => 'Schools in Vietnam have more students than schools in Canada.',
                'vietnamese' => 'Các trường ở Việt Nam có nhiều học sinh hơn các trường ở Canada.',
                'note_vi' => 'Dùng \'more... than\' khi so sánh số lượng',
            ],
            2 => [
                'english' => 'The school day in Japan is longer than in the UK.',
                'vietnamese' => 'Ngày học ở Nhật Bản dài hơn ở Anh.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'American schools have more sports activities than Vietnamese schools.',
                'vietnamese' => 'Các trường ở Mỹ có nhiều hoạt động thể thao hơn các trường ở Việt Nam.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'The uniforms in Korea are different from the uniforms in Thailand.',
                'vietnamese' => 'Đồng phục ở Hàn Quốc khác với đồng phục ở Thái Lan.',
                'note_vi' => 'Dùng \'different from\' để nói về sự khác biệt',
            ],
            5 => [
                'english' => 'Schools in Australia have better facilities than schools in my country.',
                'vietnamese' => 'Các trường ở Úc có cơ sở vật chất tốt hơn các trường ở đất nước tôi.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Vietnamese students study harder than students in some other countries.',
                'vietnamese' => 'Học sinh Việt Nam học chăm chỉ hơn học sinh ở một số đất nước khác.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'The lunch break in France is longer than in the USA.',
                'vietnamese' => 'Giờ ăn trưa ở Pháp dài hơn ở Mỹ.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Both schools have libraries, but the library in Singapore is more modern.',
                'vietnamese' => 'Cả hai trường đều có thư viện, nhưng thư viện ở Singapore hiện đại hơn.',
                'note_vi' => 'Dùng \'both... and\' để nói về sự giống nhau trước khi so sánh',
            ],
            9 => [
                'english' => 'Students in Germany have fewer classes per day than students in Vietnam.',
                'vietnamese' => 'Học sinh ở Đức có ít tiết học hơn học sinh ở Việt Nam mỗi ngày.',
                'note_vi' => 'Dùng \'fewer... than\' cho danh từ đếm được',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Exchange student sharing school information',
                'title_vi' => 'Học sinh trao đổi thông tin về trường học',
                'situation_vi' => 'Bạn là một học sinh Việt Nam đang nói chuyện với một học sinh trao đổi từ Thái Lan. Cả hai đang so sánh trường học của mình.',
                'situation_en' => 'You are a Vietnamese student talking to an exchange student from Thailand. You are both comparing your schools.',
                'ai_role' => 'Exchange student from Thailand',
                'student_role' => 'Vietnamese student',
                'opening_line' => 'Hi! Tell me about your school. Is it bigger than my school in Bangkok?',
            ],
            1 => [
                'title_en' => 'Discussing school differences during a video call',
                'title_vi' => 'Thảo luận về sự khác biệt của trường học qua video call',
                'situation_vi' => 'Bạn đang gọi video với một người bạn ở Hàn Quốc. Bạn muốn biết về trường học của bạn ấy và so sánh với trường của bạn.',
                'situation_en' => 'You are video calling a friend in South Korea. You want to know about their school and compare it with yours.',
                'ai_role' => 'Friend from South Korea',
                'student_role' => 'Vietnamese student',
                'opening_line' => 'Hello! How many students are in your school? My school has about 1,200 students.',
            ],
        ],
    ],
    '7-7' => [
        'description_vi' => 'Học sinh luyện tập nói về các phương tiện giao thông, biển báo đường bộ và an toàn giao thông.',
        'description_en' => 'Students practise talking about transport, road signs and traffic safety.',
        'patterns' => [
            0 => [
                'english' => 'How do you go to school?',
                'vietnamese' => 'Bạn đi học bằng cách nào?',
                'note_vi' => 'Dùng \'by\' + phương tiện (by bus, by bike) hoặc \'on foot\' (đi bộ)',
            ],
            1 => [
                'english' => 'I go to school by bus every day.',
                'vietnamese' => 'Tôi đi học bằng xe buýt mỗi ngày.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'The red light means stop.',
                'vietnamese' => 'Đèn đỏ có nghĩa là dừng lại.',
                'note_vi' => 'Dùng \'means\' để giải thích ý nghĩa của biển báo',
            ],
            3 => [
                'english' => 'You must wear a helmet when riding a motorbike.',
                'vietnamese' => 'Bạn phải đội mũ bảo hiểm khi đi xe máy.',
                'note_vi' => 'Dùng \'must\' cho các quy tắc an toàn bắt buộc',
            ],
            4 => [
                'english' => 'It takes me 20 minutes to get to school.',
                'vietnamese' => 'Mất 20 phút để tôi đến trường.',
                'note_vi' => '\'It takes + thời gian\' để nói về khoảng thời gian đi lại',
            ],
            5 => [
                'english' => 'The yellow light means be careful.',
                'vietnamese' => 'Đèn vàng có nghĩa là cẩn thận.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Don\'t cross the street when the light is red.',
                'vietnamese' => 'Đừng băng qua đường khi đèn đỏ.',
                'note_vi' => 'Dùng \'Don\'t\' để cấm hành động không an toàn',
            ],
            7 => [
                'english' => 'My father drives a car to work.',
                'vietnamese' => 'Bố tôi lái xe ô tô đi làm.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'What is that sign? It means no parking.',
                'vietnamese' => 'Biển báo đó là gì? Nó có nghĩa là không được đỗ xe.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Always look both ways before crossing the street.',
                'vietnamese' => 'Luôn nhìn sang hai bên trước khi băng qua đường.',
                'note_vi' => '\'Always\' nhấn mạnh tầm quan trọng của việc an toàn',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Asking about a friend\'s commute',
                'title_vi' => 'Hỏi bạn về cách đi học',
                'situation_vi' => 'Hai bạn gặp nhau trước trường. Bạn muốn biết bạn của mình đi học bằng phương tiện gì và mất bao lâu.',
                'situation_en' => 'Two friends meet before school. You want to know how your friend gets to school and how long it takes.',
                'ai_role' => 'Your classmate',
                'student_role' => 'You',
                'opening_line' => 'Hi! How do you come to school today?',
            ],
            1 => [
                'title_en' => 'Learning about traffic rules',
                'title_vi' => 'Học về các quy tắc giao thông',
                'situation_vi' => 'Bạn đang đi bộ với một người lớn. Người lớn chỉ cho bạn các biển báo giao thông và giải thích ý nghĩa của chúng.',
                'situation_en' => 'You are walking with an adult. The adult shows you traffic signs and explains what they mean.',
                'ai_role' => 'An adult (parent or teacher)',
                'student_role' => 'You (a student)',
                'opening_line' => 'Do you see that red light? What should we do?',
            ],
        ],
    ],
    '7-8' => [
        'description_vi' => 'Học sinh thực hành mời bạn đi xem phim và bình luận về bộ phim.',
        'description_en' => 'Students practise inviting a friend to watch a film and giving opinions about it.',
        'patterns' => [
            0 => [
                'english' => 'Do you want to go to the cinema this weekend?',
                'vietnamese' => 'Cậu có muốn đi xem phim vào cuối tuần này không?',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'What kind of films do you like?',
                'vietnamese' => 'Cậu thích xem những bộ phim loại nào?',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'I really enjoyed that film. It was very funny.',
                'vietnamese' => 'Tôi rất thích bộ phim đó. Nó rất hài hước.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'The main character was amazing.',
                'vietnamese' => 'Nhân vật chính rất tuyệt vời.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I didn\'t like the ending. It was boring.',
                'vietnamese' => 'Tôi không thích kết thúc. Nó rất nhàm chán.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'How much is a ticket?',
                'vietnamese' => 'Giá vé bao nhiêu tiền?',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Let\'s watch an action film. It\'s exciting!',
                'vietnamese' => 'Chúng ta xem phim hành động nhé. Nó rất kịch tính!',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'The special effects were incredible.',
                'vietnamese' => 'Những hiệu ứng đặc biệt rất tuyệt vời.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'What time does the film start?',
                'vietnamese' => 'Phim bắt đầu lúc mấy giờ?',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I give this film 9 out of 10 stars.',
                'vietnamese' => 'Tôi cho bộ phim này 9 sao trên 10 sao.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Inviting a friend to the cinema',
                'title_vi' => 'Mời bạn đi xem phim',
                'situation_vi' => 'Cậu muốn mời bạn đi xem phim vào thứ bảy. Bạn cậu không biết phim gì hay, nên cậu cần giới thiệu.',
                'situation_en' => 'You want to invite your friend to watch a film on Saturday. Your friend doesn\'t know which film is good, so you need to suggest one.',
                'ai_role' => 'Your friend',
                'student_role' => 'You',
                'opening_line' => 'Hi! What are you doing this Saturday?',
            ],
            1 => [
                'title_en' => 'Talking about a film after watching it',
                'title_vi' => 'Nói chuyện về bộ phim sau khi xem',
                'situation_vi' => 'Cậu và bạn vừa xem xong một bộ phim tại rạp chiếu. Bạn hỏi cậu về cảm nhận của cậu về bộ phim đó.',
                'situation_en' => 'You and your friend just finished watching a film at the cinema. Your friend asks you what you think about the film.',
                'ai_role' => 'Your friend',
                'student_role' => 'You',
                'opening_line' => 'So, what did you think about that film? Did you like it?',
            ],
        ],
    ],
    '7-9' => [
        'description_vi' => 'Học sinh luyện tập mô tả các lễ hội trên thế giới và những hoạt động diễn ra trong các lễ hội đó.',
        'description_en' => 'Students practise describing festivals around the world and the activities that happen at them.',
        'patterns' => [
            0 => [
                'english' => 'The festival is in spring and people celebrate with flowers.',
                'vietnamese' => 'Lễ hội diễn ra vào mùa xuân và mọi người trang trí bằng hoa.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'During the festival, families eat special food together.',
                'vietnamese' => 'Trong lễ hội, các gia đình ăn những món ăn đặc biệt cùng nhau.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'There are colorful parades in the streets.',
                'vietnamese' => 'Có những cuộc diễu hành đầy màu sắc trên các con đường.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'People wear traditional clothes at this festival.',
                'vietnamese' => 'Mọi người mặc trang phục truyền thống tại lễ hội này.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'The festival celebrates the new year and brings good luck.',
                'vietnamese' => 'Lễ hội kỷ niệm năm mới và mang lại may mắn.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Children play games and win prizes at the festival.',
                'vietnamese' => 'Trẻ em chơi các trò chơi và thắng giải thưởng tại lễ hội.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'There are fireworks and music in the evening.',
                'vietnamese' => 'Có pháo hoa và âm nhạc vào buổi tối.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'The festival lasts for three days and is very exciting.',
                'vietnamese' => 'Lễ hội kéo dài ba ngày và rất thú vị.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'People give gifts and cards to their friends and family.',
                'vietnamese' => 'Mọi người tặng quà và thiệp cho bạn bè và gia đình.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'At the festival, there are food stalls selling delicious snacks.',
                'vietnamese' => 'Tại lễ hội, có những quầy bán đồ ăn nhẹ ngon lành.',
                'note_vi' => 'Quầy hàng = stall, quầy bán = selling stall',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Telling a friend about a festival you visited',
                'title_vi' => 'Kể cho bạn về một lễ hội bạn đã tham gia',
                'situation_vi' => 'Bạn vừa tham gia một lễ hội ở Việt Nam hoặc nước ngoài. Bạn muốn kể cho bạn cùng lớp về những gì bạn thấy và làm tại lễ hội đó.',
                'situation_en' => 'You just visited a festival in Vietnam or another country. You want to tell your classmate about what you saw and did at the festival.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A student who visited a festival',
                'opening_line' => 'Hi! I heard you went to a festival last week. What was it like?',
            ],
            1 => [
                'title_en' => 'Asking about a festival you want to know more about',
                'title_vi' => 'Hỏi về một lễ hội mà bạn muốn biết thêm',
                'situation_vi' => 'Bạn đang xem một video về một lễ hội nước ngoài trên mạng. Bạn muốn hỏi bạn bè của bạn (người từng sống ở nước đó) về những hoạt động và truyền thống của lễ hội đó.',
                'situation_en' => 'You are watching a video about a foreign festival online. You want to ask your friend (who has lived in that country) about the activities and traditions of that festival.',
                'ai_role' => 'Your friend who lived in another country',
                'student_role' => 'A curious student asking about a festival',
                'opening_line' => 'I saw a video about a festival in Japan. Can you tell me what people do there?',
            ],
        ],
    ],
    '7-10' => [
        'description_vi' => 'Học sinh thực hành nói về các nguồn năng lượng khác nhau và cách tiết kiệm điện trong nhà.',
        'description_en' => 'Students practise talking about different energy sources and how to save electricity at home.',
        'patterns' => [
            0 => [
                'english' => 'Solar energy comes from the sun.',
                'vietnamese' => 'Năng lượng mặt trời đến từ mặt trời.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'We use wind energy to make electricity.',
                'vietnamese' => 'Chúng ta sử dụng năng lượng gió để tạo ra điện.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'Coal and oil are fossil fuels.',
                'vietnamese' => 'Than đá và dầu là nhiên liệu hóa thạch.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Hydroelectric power comes from water.',
                'vietnamese' => 'Năng lượng thủy điện đến từ nước.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'We should turn off the lights when we leave the room.',
                'vietnamese' => 'Chúng ta nên tắt đèn khi rời khỏi phòng.',
                'note_vi' => 'Dùng \'should\' để đưa ra lời khuyên.',
            ],
            5 => [
                'english' => 'Don\'t leave the fan on all day.',
                'vietnamese' => 'Đừng để quạt bật cả ngày.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Using renewable energy is good for the environment.',
                'vietnamese' => 'Sử dụng năng lượng tái tạo tốt cho môi trường.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'How much electricity does your family use each month?',
                'vietnamese' => 'Gia đình bạn sử dụng bao nhiêu điện mỗi tháng?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'We can save energy by using LED bulbs.',
                'vietnamese' => 'Chúng ta có thể tiết kiệm năng lượng bằng cách sử dụng bóng đèn LED.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Nuclear energy is powerful but dangerous.',
                'vietnamese' => 'Năng lượng hạt nhân mạnh nhưng nguy hiểm.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about energy sources at school',
                'title_vi' => 'Nói về các nguồn năng lượng ở trường',
                'situation_vi' => 'Bạn và bạn cùng lớp đang thảo luận về các loại năng lượng khác nhau trong bài học Khoa học. Cô giáo yêu cầu các bạn nói về những nguồn năng lượng mà Việt Nam sử dụng.',
                'situation_en' => 'You and your classmate are discussing different types of energy in Science class. Your teacher asks you to talk about energy sources that Vietnam uses.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A student in the class',
                'opening_line' => 'Hi! Do you know what energy sources Vietnam uses the most?',
            ],
            1 => [
                'title_en' => 'Helping family save electricity',
                'title_vi' => 'Giúp gia đình tiết kiệm điện',
                'situation_vi' => 'Hóa đơn tiền điện của gia đình bạn rất cao. Bố mẹ bạn muốn biết cách nào để giảm chi phí điện. Bạn đề xuất một số cách tiết kiệm điện đơn giản.',
                'situation_en' => 'Your family\'s electricity bill is very high. Your parents want to know how to reduce the cost. You suggest some simple ways to save electricity.',
                'ai_role' => 'Your parent',
                'student_role' => 'A helpful child',
                'opening_line' => 'Our electricity bill is too expensive this month. Can you help us save energy?',
            ],
        ],
    ],
    '7-11' => [
        'description_vi' => 'Học sinh sẽ luyện tập dự đoán và mô tả các cách du lịch trong tương lai.',
        'description_en' => 'Students will practise predicting and describing ways people will travel in the future.',
        'patterns' => [
            0 => [
                'english' => 'In the future, people will travel by flying cars.',
                'vietnamese' => 'Trong tương lai, mọi người sẽ du lịch bằng ô tô bay.',
                'note_vi' => 'Dùng \'will + động từ\' để nói về tương lai.',
            ],
            1 => [
                'english' => 'I think submarines will take tourists to the ocean.',
                'vietnamese' => 'Tôi nghĩ tàu ngầm sẽ đưa khách du lịch xuống đại dương.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'Trains will be faster and more comfortable than now.',
                'vietnamese' => 'Tàu hỏa sẽ nhanh hơn và thoải mái hơn bây giờ.',
                'note_vi' => 'So sánh hơn: faster, more comfortable.',
            ],
            3 => [
                'english' => 'Will space travel be possible in 2050?',
                'vietnamese' => 'Liệu du lịch vũ trụ có thể xảy ra vào năm 2050 không?',
                'note_vi' => 'Câu hỏi về tương lai dùng \'Will...?\'',
            ],
            4 => [
                'english' => 'People won\'t need to drive cars themselves.',
                'vietnamese' => 'Mọi người sẽ không cần lái ô tô bằng tay nữa.',
                'note_vi' => 'Phủ định tương lai: won\'t + động từ.',
            ],
            5 => [
                'english' => 'Robots will help tourists find hotels and restaurants.',
                'vietnamese' => 'Robot sẽ giúp khách du lịch tìm khách sạn và nhà hàng.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'In the future, you will travel from Hà Nội to Sài Gòn in one hour.',
                'vietnamese' => 'Trong tương lai, bạn sẽ du lịch từ Hà Nội đến Sài Gòn trong một giờ.',
                'note_vi' => 'Dùng địa danh thực tế ở Việt Nam.',
            ],
            7 => [
                'english' => 'Do you think flying taxis will be cheap?',
                'vietnamese' => 'Bạn có nghĩ taxi bay sẽ rẻ không?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Holidays will be more exciting with virtual reality.',
                'vietnamese' => 'Kỳ nghỉ sẽ thú vị hơn với công nghệ thực tế ảo.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Everyone will be able to visit the Moon one day.',
                'vietnamese' => 'Mọi người sẽ có thể thăm Mặt Trăng một ngày nào đó.',
                'note_vi' => 'Be able to = có khả năng.',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about future travel plans',
                'title_vi' => 'Nói về kế hoạch du lịch trong tương lai',
                'situation_vi' => 'Bạn và bạn của bạn đang thảo luận về cách mọi người sẽ du lịch vào năm 2050. Bạn muốn biết bạn của bạn nghĩ gì về những phương tiện giao thông mới.',
                'situation_en' => 'You and your friend are discussing how people will travel in 2050. You want to know what your friend thinks about new types of transport.',
                'ai_role' => 'Your friend',
                'student_role' => 'You',
                'opening_line' => 'Do you think people will still use cars in 2050?',
            ],
            1 => [
                'title_en' => 'Imagining a trip to the future',
                'title_vi' => 'Tưởng tượng một chuyến du lịch trong tương lai',
                'situation_vi' => 'Một nhà báo đang phỏng vấn bạn về chuyến du lịch tương lai của bạn. Bạn sẽ mô tả bạn sẽ đi đâu, bằng cách nào, và sẽ làm gì ở đó.',
                'situation_en' => 'A reporter is interviewing you about your future trip. You will describe where you will go, how you will travel, and what you will do there.',
                'ai_role' => 'A reporter',
                'student_role' => 'A young traveller',
                'opening_line' => 'Tell me, where will you travel in the future?',
            ],
        ],
    ],
    '7-12' => [
        'description_vi' => 'Học sinh sẽ thực hành giới thiệu các nước nói tiếng Anh, con người và những địa điểm nổi tiếng.',
        'description_en' => 'Students will practise introducing English-speaking countries, their people, and famous places.',
        'patterns' => [
            0 => [
                'english' => 'Australia is a large country in the Southern Hemisphere.',
                'vietnamese' => 'Úc là một đất nước lớn ở bán cầu Nam.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'The United Kingdom includes England, Scotland, Wales, and Northern Ireland.',
                'vietnamese' => 'Vương quốc Anh bao gồm Anh, Scotland, Wales và Bắc Ireland.',
                'note_vi' => 'UK = United Kingdom (Vương quốc Anh)',
            ],
            2 => [
                'english' => 'Canada is famous for Niagara Falls and the Rocky Mountains.',
                'vietnamese' => 'Canada nổi tiếng vì Thác Niagara và dãy núi Rocky.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'People from New Zealand are called Kiwis.',
                'vietnamese' => 'Người từ New Zealand được gọi là Kiwis.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'The United States has 50 states and many famous cities.',
                'vietnamese' => 'Hoa Kỳ có 50 bang và nhiều thành phố nổi tiếng.',
                'note_vi' => 'USA = United States of America (Hoa Kỳ)',
            ],
            5 => [
                'english' => 'Big Ben is a famous clock tower in London, England.',
                'vietnamese' => 'Big Ben là một tòa tháp đồng hồ nổi tiếng ở London, Anh.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'The Statue of Liberty is a symbol of the United States.',
                'vietnamese' => 'Tượng Nữ thần Tự do là biểu tượng của Hoa Kỳ.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Irish people speak English and Irish in Ireland.',
                'vietnamese' => 'Người Ireland nói tiếng Anh và tiếng Ireland ở Ireland.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Singapore is a small but very developed country in Southeast Asia.',
                'vietnamese' => 'Singapore là một đất nước nhỏ nhưng rất phát triển ở Đông Nam Á.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'South Africa has three capital cities and eleven official languages.',
                'vietnamese' => 'Nam Phi có ba thủ đô và mười một ngôn ngữ chính thức.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Presenting a country at school',
                'title_vi' => 'Thuyết trình về một nước tại trường',
                'situation_vi' => 'Em đang chuẩn bị thuyết trình về một nước nói tiếng Anh cho lớp. Cô giáo muốn em giới thiệu vị trí, con người và những địa điểm nổi tiếng.',
                'situation_en' => 'You are preparing a presentation about an English-speaking country for your class. Your teacher wants you to introduce its location, people, and famous places.',
                'ai_role' => 'Your teacher',
                'student_role' => 'A student giving a presentation',
                'opening_line' => 'Good morning, class. Today we have a presentation about an English-speaking country. Please tell us about it.',
            ],
            1 => [
                'title_en' => 'Meeting a visitor from another country',
                'title_vi' => 'Gặp một du khách từ nước khác',
                'situation_vi' => 'Em gặp một du khách người Canada tại một quán cà phê ở Hà Nội. Du khách muốn biết em biết gì về Canada.',
                'situation_en' => 'You meet a Canadian visitor at a café in Hanoi. The visitor wants to know what you know about Canada.',
                'ai_role' => 'A Canadian visitor',
                'student_role' => 'A Vietnamese student',
                'opening_line' => 'Hi! I\'m from Canada. Have you ever heard about my country? What do you know about it?',
            ],
        ],
    ],
    '8-1' => [
        'description_vi' => 'Học sinh thực hành nói về những hoạt động mình thích và không thích làm trong thời gian rảnh.',
        'description_en' => 'Students practise talking about activities they like and dislike doing in their free time.',
        'patterns' => [
            0 => [
                'english' => 'I like playing football after school.',
                'vietnamese' => 'Tôi thích chơi bóng đá sau giờ học.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'I don\'t like watching TV very much.',
                'vietnamese' => 'Tôi không thích xem TV lắm.',
                'note_vi' => 'Dùng \'very much\' để nhấn mạnh mức độ không thích',
            ],
            2 => [
                'english' => 'My favourite hobby is reading comic books.',
                'vietnamese' => 'Sở thích yêu thích của tôi là đọc truyện tranh.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'I enjoy spending time with my friends at the café.',
                'vietnamese' => 'Tôi thích dành thời gian với bạn bè ở quán cà phê.',
                'note_vi' => '\'Enjoy\' + V-ing để nói về những hoạt động bạn yêu thích',
            ],
            4 => [
                'english' => 'I hate doing homework on weekends.',
                'vietnamese' => 'Tôi ghét làm bài tập về nhà vào cuối tuần.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Do you like playing video games?',
                'vietnamese' => 'Bạn có thích chơi trò chơi điện tử không?',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'What do you do in your free time?',
                'vietnamese' => 'Bạn làm gì trong thời gian rảnh?',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'I prefer drawing to playing sports.',
                'vietnamese' => 'Tôi thích vẽ hơn chơi thể thao.',
                'note_vi' => 'Dùng \'prefer...to...\' để so sánh hai hoạt động',
            ],
            8 => [
                'english' => 'On weekends, I usually go swimming at the pool.',
                'vietnamese' => 'Vào cuối tuần, tôi thường đi bơi ở bể bơi.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I\'m interested in learning to play the guitar.',
                'vietnamese' => 'Tôi quan tâm đến việc học chơi đàn guitar.',
                'note_vi' => '\'Be interested in\' + V-ing để nói về sở thích mới',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Chat with a classmate about weekend plans',
                'title_vi' => 'Trò chuyện với bạn cùng lớp về kế hoạch cuối tuần',
                'situation_vi' => 'Bạn gặp một bạn cùng lớp vào sáng thứ Hai. Bạn muốn biết bạn ấy đã làm gì vào cuối tuần vừa rồi.',
                'situation_en' => 'You meet a classmate on Monday morning. You want to know what they did last weekend.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A student asking about the weekend',
                'opening_line' => 'Hi! How was your weekend? Did you do anything fun?',
            ],
            1 => [
                'title_en' => 'Tell a friend about your favourite hobbies',
                'title_vi' => 'Kể cho bạn về những sở thích yêu thích của bạn',
                'situation_vi' => 'Một bạn mới chuyển đến lớp bạn. Bạn muốn giới thiệu những hoạt động mà bạn thích làm trong thời gian rảnh.',
                'situation_en' => 'A new student has just joined your class. You want to tell them about the activities you like to do in your free time.',
                'ai_role' => 'The new student',
                'student_role' => 'A student introducing their hobbies',
                'opening_line' => 'Hi! I\'m new here. What do you like to do after school?',
            ],
        ],
    ],
    '8-2' => [
        'description_vi' => 'Học sinh sẽ luyện tập so sánh cuộc sống ở nông thôn và thành phố bằng tiếng Anh.',
        'description_en' => 'Students will practise comparing life in the countryside and the city in English.',
        'patterns' => [
            0 => [
                'english' => 'The countryside is quieter than the city.',
                'vietnamese' => 'Nông thôn yên tĩnh hơn thành phố.',
                'note_vi' => 'Dùng \'quieter\' để nói về âm thanh, không dùng \'more quiet\'',
            ],
            1 => [
                'english' => 'In the city, there are more shops and restaurants.',
                'vietnamese' => 'Ở thành phố, có nhiều cửa hàng và nhà hàng hơn.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'The air in the countryside is fresher than in the city.',
                'vietnamese' => 'Không khí ở nông thôn sạch hơn ở thành phố.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'People in the countryside work on farms.',
                'vietnamese' => 'Mọi người ở nông thôn làm việc trên nông trại.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Life in the city is busier and more expensive.',
                'vietnamese' => 'Cuộc sống ở thành phố bận rộn và đắt đỏ hơn.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'The countryside has fewer cars but more animals.',
                'vietnamese' => 'Nông thôn có ít ô tô nhưng nhiều động vật hơn.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'In the city, there are more jobs and better schools.',
                'vietnamese' => 'Ở thành phố, có nhiều việc làm và trường học tốt hơn.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'The countryside is a good place to relax.',
                'vietnamese' => 'Nông thôn là nơi tốt để thư giãn.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'City people have more entertainment, but countryside people have more free time.',
                'vietnamese' => 'Người thành phố có nhiều giải trí hơn, nhưng người nông thôn có nhiều thời gian rảnh hơn.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'The countryside is not as crowded as the city.',
                'vietnamese' => 'Nông thôn không đông đúc như thành phố.',
                'note_vi' => 'Cấu trúc \'not as ... as\' để so sánh tiêu cực',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about your village visit',
                'title_vi' => 'Nói chuyện về chuyến thăm làng quê',
                'situation_vi' => 'Bạn vừa về từ làng quê của bà ngoại. Bạn gặp một bạn học ở thành phố và kể cho bạn ấy nghe về cuộc sống ở đó.',
                'situation_en' => 'You just came back from your grandmother\'s village. You meet a friend from the city and tell them about life there.',
                'ai_role' => 'Your city friend',
                'student_role' => 'A student who visited the countryside',
                'opening_line' => 'Hi! Where did you go last week? You look happy!',
            ],
            1 => [
                'title_en' => 'Choosing where to live',
                'title_vi' => 'Lựa chọn nơi sống',
                'situation_vi' => 'Bạn và cha mẹ đang thảo luận về việc chuyển nhà. Bạn muốn sống ở nông thôn nhưng cha mẹ muốn sống ở thành phố. Bạn cố gắng thuyết phục họ.',
                'situation_en' => 'You and your parents are talking about moving. You want to live in the countryside but your parents want to live in the city. You try to convince them.',
                'ai_role' => 'Your parent',
                'student_role' => 'A teenager who prefers the countryside',
                'opening_line' => 'I think we should move to the city. There are better schools and more jobs there. What do you think?',
            ],
        ],
    ],
    '8-3' => [
        'description_vi' => 'Học sinh luyện tập nói về cuộc sống tuổi teen, áp lực học tập và lời khuyên từ bạn bè hoặc người lớn.',
        'description_en' => 'Students practise talking about teenage life, school pressure and advice from friends or adults.',
        'patterns' => [
            0 => [
                'english' => 'I have too much homework every day.',
                'vietnamese' => 'Tôi có quá nhiều bài tập về nhà mỗi ngày.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'My parents want me to study hard for the exam.',
                'vietnamese' => 'Bố mẹ tôi muốn tôi học chăm chỉ cho kỳ thi.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'I feel stressed about my grades.',
                'vietnamese' => 'Tôi cảm thấy căng thẳng về điểm số của mình.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Can you give me some advice?',
                'vietnamese' => 'Bạn có thể cho tôi một số lời khuyên không?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'You should take a break and relax.',
                'vietnamese' => 'Bạn nên nghỉ ngơi và thư giãn.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'I like playing football with my friends after school.',
                'vietnamese' => 'Tôi thích chơi bóng đá với bạn bè sau giờ học.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'My biggest problem is managing my time.',
                'vietnamese' => 'Vấn đề lớn nhất của tôi là quản lý thời gian.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'I think you should talk to your teacher about this.',
                'vietnamese' => 'Tôi nghĩ bạn nên nói chuyện với giáo viên về điều này.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Teenagers need time to have fun and rest.',
                'vietnamese' => 'Những người tuổi teen cần thời gian để vui chơi và nghỉ ngơi.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Do you ever feel worried about your future?',
                'vietnamese' => 'Bạn có bao giờ cảm thấy lo lắng về tương lai của mình không?',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking to a friend about school stress',
                'title_vi' => 'Nói chuyện với bạn về áp lực học tập',
                'situation_vi' => 'Bạn cảm thấy rất căng thẳng vì có nhiều bài kiểm tra tuần này. Bạn gặp một người bạn thân và muốn chia sẻ cảm xúc của mình.',
                'situation_en' => 'You feel very stressed because you have many tests this week. You meet a close friend and want to share your feelings.',
                'ai_role' => 'Your close friend',
                'student_role' => 'A stressed teenager',
                'opening_line' => 'Hi! You look worried. What\'s wrong?',
            ],
            1 => [
                'title_en' => 'Getting advice from an older sibling',
                'title_vi' => 'Nhận lời khuyên từ anh chị em lớn hơn',
                'situation_vi' => 'Bạn muốn biết làm thế nào để cân bằng giữa học tập và các hoạt động yêu thích. Bạn hỏi anh hoặc chị của mình để xin lời khuyên.',
                'situation_en' => 'You want to know how to balance studying and your hobbies. You ask your older brother or sister for advice.',
                'ai_role' => 'Your older sibling',
                'student_role' => 'A teenager seeking advice',
                'opening_line' => 'Hey, I noticed you seem busy all the time. Is everything okay?',
            ],
        ],
    ],
    '8-4' => [
        'description_vi' => 'Học sinh sẽ luyện tập giới thiệu về trang phục và phong tục của các dân tộc Việt Nam.',
        'description_en' => 'Students will practise introducing the customs and costumes of Vietnamese ethnic groups.',
        'patterns' => [
            0 => [
                'english' => 'The Tay people wear traditional clothes with bright colours.',
                'vietnamese' => 'Người Tày mặc quần áo truyền thống có màu sắc rực rỡ.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'This costume is special because it shows their culture.',
                'vietnamese' => 'Bộ trang phục này đặc biệt vì nó thể hiện văn hóa của họ.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'The Hmong people have a festival every year in the mountains.',
                'vietnamese' => 'Người Hmông có một lễ hội hàng năm trên núi.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Women often wear long skirts and silver jewellery.',
                'vietnamese' => 'Phụ nữ thường mặc váy dài và trang sức bằng bạc.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'The embroidery on their clothes tells stories about their life.',
                'vietnamese' => 'Những hoa văn thêu trên quần áo kể về cuộc sống của họ.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'This tradition has been passed down for many generations.',
                'vietnamese' => 'Truyền thống này đã được truyền lại qua nhiều thế hệ.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'The Dao people are known for their beautiful indigo cloth.',
                'vietnamese' => 'Người Dao nổi tiếng với những tấm vải chàm đẹp.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'They celebrate Tet with special foods and family gatherings.',
                'vietnamese' => 'Họ kỷ niệm Tết với những món ăn đặc biệt và những buổi họp mặt gia đình.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Young people learn these customs from their parents and grandparents.',
                'vietnamese' => 'Những người trẻ tuổi học những phong tục này từ cha mẹ và ông bà của họ.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Each ethnic group has unique music and dance at their festivals.',
                'vietnamese' => 'Mỗi dân tộc có âm nhạc và khiêu vũ độc đáo tại các lễ hội của họ.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Museum Guide Explaining Ethnic Costumes',
                'title_vi' => 'Hướng dẫn viên bảo tàng giải thích trang phục dân tộc',
                'situation_vi' => 'Bạn là một hướng dẫn viên tại bảo tàng Dân tộc học ở Hà Nội. Một du khách nước ngoài muốn biết về trang phục của các dân tộc thiểu số.',
                'situation_en' => 'You are a guide at the Ethnology Museum in Hanoi. A foreign tourist wants to learn about the costumes of ethnic minorities.',
                'ai_role' => 'Foreign tourist visiting the museum',
                'student_role' => 'Museum guide',
                'opening_line' => 'Excuse me, can you tell me about these beautiful clothes? What ethnic group wears them?',
            ],
            1 => [
                'title_en' => 'Introducing Your Friend\'s Ethnic Traditions',
                'title_vi' => 'Giới thiệu truyền thống dân tộc của bạn bè',
                'situation_vi' => 'Bạn đang nói chuyện với một bạn học từ Hà Nội. Bạn muốn kể cho bạn ấy nghe về các phong tục và trang phục của dân tộc nơi bạn sống.',
                'situation_en' => 'You are talking with a friend from Hanoi. You want to tell them about the customs and costumes of the ethnic group where you live.',
                'ai_role' => 'Your friend from Hanoi',
                'student_role' => 'You, from an ethnic minority area',
                'opening_line' => 'I heard your village has special traditions. Can you tell me about your traditional clothes?',
            ],
        ],
    ],
    '8-5' => [
        'description_vi' => 'Học sinh luyện tập nói về phong tục gia đình và những điều mọi người nên làm trong các dịp lễ hội.',
        'description_en' => 'Students practise talking about family customs and what people should do during festivals and celebrations.',
        'patterns' => [
            0 => [
                'english' => 'In my family, we always visit grandparents on Tet.',
                'vietnamese' => 'Trong gia đình tôi, chúng tôi luôn thăm ông bà vào dịp Tết.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'People should wear new clothes on the first day of the year.',
                'vietnamese' => 'Mọi người nên mặc quần áo mới vào ngày đầu tiên của năm.',
                'note_vi' => 'Dùng \'should\' để nói về những điều nên làm',
            ],
            2 => [
                'english' => 'We have a tradition of eating sticky rice cakes at home.',
                'vietnamese' => 'Chúng tôi có truyền thống ăn bánh chưng ở nhà.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Children must respect their parents and teachers.',
                'vietnamese' => 'Trẻ em phải tôn trọng cha mẹ và thầy cô.',
                'note_vi' => '\'must\' dùng cho những quy tắc bắt buộc',
            ],
            4 => [
                'english' => 'My family celebrates Mid-Autumn Festival with lanterns and mooncakes.',
                'vietnamese' => 'Gia đình tôi kỷ niệm Tết Trung Thu với đèn lồng và bánh Trung Thu.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'It is important to give red envelopes to young children.',
                'vietnamese' => 'Điều quan trọng là tặng lì xì cho trẻ em.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'We shouldn\'t make noise or argue during Tet holidays.',
                'vietnamese' => 'Chúng ta không nên gây tiếng ồn hoặc cãi nhau trong dịp Tết.',
                'note_vi' => '\'shouldn\'t\' = không nên làm điều gì',
            ],
            7 => [
                'english' => 'Every year, my grandmother cooks special dishes for the family.',
                'vietnamese' => 'Mỗi năm, bà tôi nấu những món ăn đặc biệt cho gia đình.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Young people should help their parents prepare for the celebration.',
                'vietnamese' => 'Những người trẻ nên giúp cha mẹ chuẩn bị cho lễ hội.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'It\'s a custom to clean the house before Tet to bring good luck.',
                'vietnamese' => 'Đó là phong tục dọn dẹp nhà trước Tết để mang lại may mắn.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about family customs',
                'title_vi' => 'Nói về phong tục gia đình',
                'situation_vi' => 'Hai bạn học sinh đang trò chuyện về những phong tục trong gia đình của họ. Một bạn hỏi bạn kia về những gì gia đình họ làm vào dịp Tết.',
                'situation_en' => 'Two students are talking about customs in their families. One student asks the other what their family does during Tet.',
                'ai_role' => 'A classmate',
                'student_role' => 'A student sharing about your family\'s Tet traditions',
                'opening_line' => 'What does your family do on Tet? Do you have any special customs?',
            ],
            1 => [
                'title_en' => 'Discussing what people should do',
                'title_vi' => 'Thảo luận về những điều mọi người nên làm',
                'situation_vi' => 'Một giáo viên đang hỏi học sinh về những điều mọi người nên làm để tôn trọng phong tục truyền thống. Học sinh cần giải thích những quy tắc và hành động quan trọng.',
                'situation_en' => 'A teacher is asking students what people should do to respect traditional customs. Students need to explain important rules and actions.',
                'ai_role' => 'A teacher',
                'student_role' => 'A student explaining what people should do during celebrations',
                'opening_line' => 'Can you tell me what people should do to show respect for our traditions?',
            ],
        ],
    ],
    '8-6' => [
        'description_vi' => 'Học sinh luyện tập so sánh lối sống và nói về thay đổi thói quen hàng ngày.',
        'description_en' => 'Students practise comparing lifestyles and talking about changing daily habits.',
        'patterns' => [
            0 => [
                'english' => 'I usually wake up at 6 o\'clock, but my sister wakes up at 7.',
                'vietnamese' => 'Tôi thường thức dậy lúc 6 giờ, nhưng chị tôi thức dậy lúc 7.',
                'note_vi' => 'Dùng \'usually\' để nói về thói quen thường xuyên',
            ],
            1 => [
                'english' => 'My lifestyle is healthier than my brother\'s.',
                'vietnamese' => 'Lối sống của tôi khỏe mạnh hơn lối sống của anh tôi.',
                'note_vi' => 'So sánh hơn với tính từ: healthier, busier, more active',
            ],
            2 => [
                'english' => 'I used to eat fast food every day, but now I eat it once a week.',
                'vietnamese' => 'Tôi từng ăn đồ ăn nhanh mỗi ngày, nhưng bây giờ tôi ăn nó một lần một tuần.',
                'note_vi' => '\'used to\' cho thói quen cũ đã thay đổi',
            ],
            3 => [
                'english' => 'My friend spends more time on social media than I do.',
                'vietnamese' => 'Bạn tôi dành nhiều thời gian cho mạng xã hội hơn tôi.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I have changed my habit of staying up late.',
                'vietnamese' => 'Tôi đã thay đổi thói quen thức khuya của mình.',
                'note_vi' => 'Dùng \'have changed\' để nói về thay đổi gần đây',
            ],
            5 => [
                'english' => 'My parents\' lifestyle is different from mine.',
                'vietnamese' => 'Lối sống của bố mẹ tôi khác với lối sống của tôi.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I exercise more regularly now than before.',
                'vietnamese' => 'Bây giờ tôi tập thể dục thường xuyên hơn trước đây.',
                'note_vi' => 'Dùng \'more regularly\' để so sánh tần suất',
            ],
            7 => [
                'english' => 'My lifestyle is the same as my best friend\'s.',
                'vietnamese' => 'Lối sống của tôi giống như lối sống của bạn thân tôi.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I go to bed earlier than I used to.',
                'vietnamese' => 'Tôi đi ngủ sớm hơn so với trước đây.',
                'note_vi' => 'So sánh thời gian với \'earlier\' hoặc \'later\'',
            ],
            9 => [
                'english' => 'My diet is healthier because I eat more vegetables.',
                'vietnamese' => 'Chế độ ăn của tôi khỏe mạnh hơn vì tôi ăn nhiều rau hơn.',
                'note_vi' => 'Giải thích lý do thay đổi với \'because\'',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Comparing daily routines with a classmate',
                'title_vi' => 'So sánh thói quen hàng ngày với bạn cùng lớp',
                'situation_vi' => 'Bạn và bạn cùng lớp đang nói chuyện về cách họ sống. Bạn muốn biết bạn ấy thức dậy lúc mấy giờ, ăn gì vào bữa sáng, và có tập thể dục không.',
                'situation_en' => 'You and your classmate are talking about how you live. You want to know what time they wake up, what they eat for breakfast, and if they exercise.',
                'ai_role' => 'Your classmate',
                'student_role' => 'You',
                'opening_line' => 'Hi! What time do you usually wake up in the morning?',
            ],
            1 => [
                'title_en' => 'Talking about lifestyle changes with a family member',
                'title_vi' => 'Nói về thay đổi lối sống với thành viên gia đình',
                'situation_vi' => 'Bạn đang nói chuyện với anh/chị hoặc bố mẹ về những thay đổi trong lối sống của bạn. Bạn muốn kể rằng bạn đã bỏ thói quen nào và bắt đầu làm gì mới.',
                'situation_en' => 'You are talking to your older brother/sister or parent about changes in your lifestyle. You want to tell them what bad habits you have stopped and what new things you have started.',
                'ai_role' => 'Your parent or older sibling',
                'student_role' => 'You',
                'opening_line' => 'I\'ve noticed you look healthier these days. Have you changed your lifestyle?',
            ],
        ],
    ],
    '8-7' => [
        'description_vi' => 'Học sinh luyện tập nói về các loại ô nhiễm và những hành động bảo vệ môi trường.',
        'description_en' => 'Students practise talking about types of pollution and actions to protect the environment.',
        'patterns' => [
            0 => [
                'english' => 'Air pollution is very serious in big cities.',
                'vietnamese' => 'Ô nhiễm không khí rất nghiêm trọng ở các thành phố lớn.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'We should reduce plastic bags to protect the ocean.',
                'vietnamese' => 'Chúng ta nên giảm sử dụng túi nhựa để bảo vệ đại dương.',
                'note_vi' => 'Dùng \'should\' để đưa ra lời khuyên về bảo vệ môi trường.',
            ],
            2 => [
                'english' => 'Factories produce a lot of waste and pollute the rivers.',
                'vietnamese' => 'Các nhà máy sản xuất nhiều chất thải và làm ô nhiễm sông.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'I turn off the lights when I leave the room to save energy.',
                'vietnamese' => 'Tôi tắt đèn khi rời phòng để tiết kiệm năng lượng.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Planting trees helps clean the air and makes our city greener.',
                'vietnamese' => 'Trồng cây giúp làm sạch không khí và làm cho thành phố xanh hơn.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'We must not throw rubbish into the sea.',
                'vietnamese' => 'Chúng ta không được vứt rác xuống biển.',
                'note_vi' => 'Dùng \'must not\' để nói về điều cấm kỵ.',
            ],
            6 => [
                'english' => 'Using public transport is better than driving a car for the environment.',
                'vietnamese' => 'Sử dụng phương tiện công cộng tốt hơn lái ô tô đối với môi trường.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Water pollution affects the health of fish and people.',
                'vietnamese' => 'Ô nhiễm nước ảnh hưởng đến sức khỏe của cá và con người.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Can we recycle paper and plastic to help the environment?',
                'vietnamese' => 'Chúng ta có thể tái chế giấy và nhựa để giúp bảo vệ môi trường không?',
                'note_vi' => 'Dùng câu hỏi để khuyến khích hành động bảo vệ môi trường.',
            ],
            9 => [
                'english' => 'If we don\'t protect nature now, future generations will suffer.',
                'vietnamese' => 'Nếu chúng ta không bảo vệ thiên nhiên bây giờ, thế hệ tương lai sẽ chịu đựng.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Discussing pollution at school',
                'title_vi' => 'Thảo luận về ô nhiễm ở trường',
                'situation_vi' => 'Bạn và bạn cùng lớp đang nói chuyện về các vấn đề môi trường ở thành phố Hà Nội. Bạn muốn biết ý kiến của bạn về ô nhiễm không khí.',
                'situation_en' => 'You and your classmate are talking about environmental problems in Hanoi. You want to know your friend\'s opinion about air pollution.',
                'ai_role' => 'Your classmate',
                'student_role' => 'You',
                'opening_line' => 'Do you think air pollution is a big problem in Hanoi?',
            ],
            1 => [
                'title_en' => 'Planning an environmental project',
                'title_vi' => 'Lên kế hoạch cho một dự án bảo vệ môi trường',
                'situation_vi' => 'Bạn và bạn đang lên kế hoạch cho một dự án bảo vệ môi trường ở trường. Bạn đề xuất các ý tưởng để giảm rác thải và bảo vệ thiên nhiên.',
                'situation_en' => 'You and your friend are planning an environmental protection project at school. You suggest ideas to reduce waste and protect nature.',
                'ai_role' => 'Your friend',
                'student_role' => 'You',
                'opening_line' => 'I think we should do something to help the environment. What do you suggest?',
            ],
        ],
    ],
    '8-8' => [
        'description_vi' => 'Học sinh thực hành hỏi giá, chọn size, mua hàng và trả hàng trong các tình huống mua sắm thực tế.',
        'description_en' => 'Students practise asking prices, choosing sizes, buying things and returning items in real shopping situations.',
        'patterns' => [
            0 => [
                'english' => 'How much is this T-shirt?',
                'vietnamese' => 'Cái áo phông này bao nhiêu tiền?',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'Do you have this in size M?',
                'vietnamese' => 'Bạn có cái này size M không?',
                'note_vi' => 'Dùng \'size\' hoặc \'cỡ\' đều được',
            ],
            2 => [
                'english' => 'That\'s too expensive. Do you have anything cheaper?',
                'vietnamese' => 'Cái đó mắc quá. Bạn có cái nào rẻ hơn không?',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'I\'ll take two pairs of jeans, please.',
                'vietnamese' => 'Cho tôi hai cái quần jean, vui lòng.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Can I try this on?',
                'vietnamese' => 'Tôi có thể thử cái này không?',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'This doesn\'t fit. Can I exchange it for a larger size?',
                'vietnamese' => 'Cái này không vừa. Tôi có thể đổi size lớn hơn được không?',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I want to return this shirt. It has a hole in it.',
                'vietnamese' => 'Tôi muốn trả lại cái áo này. Nó bị rách.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'What\'s the price per kilogram?',
                'vietnamese' => 'Giá mỗi kilogram bao nhiêu?',
                'note_vi' => 'Dùng cho mua rau, quả, thịt...',
            ],
            8 => [
                'english' => 'Do you accept payment by card?',
                'vietnamese' => 'Bạn có nhận thanh toán bằng thẻ không?',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I\'m looking for a blue dress. Do you have any in stock?',
                'vietnamese' => 'Tôi đang tìm một cái váy xanh. Bạn có hàng không?',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Buying clothes at a shop',
                'title_vi' => 'Mua quần áo ở cửa hàng',
                'situation_vi' => 'Bạn vào cửa hàng quần áo và muốn mua một cái áo khoác. Bạn cần hỏi giá, xem size và quyết định có mua hay không.',
                'situation_en' => 'You go into a clothes shop and want to buy a jacket. You need to ask the price, check the size and decide whether to buy it.',
                'ai_role' => 'Shop assistant',
                'student_role' => 'Customer',
                'opening_line' => 'Hello! Can I help you today?',
            ],
            1 => [
                'title_en' => 'Returning a faulty item',
                'title_vi' => 'Trả lại hàng bị lỗi',
                'situation_vi' => 'Bạn mua một cái quần hôm qua nhưng hôm nay phát hiện nó bị rách. Bạn quay lại cửa hàng để trả hàng hoặc đổi hàng.',
                'situation_en' => 'You bought a pair of trousers yesterday but today you found it is torn. You go back to the shop to return it or exchange it.',
                'ai_role' => 'Shop manager',
                'student_role' => 'Customer',
                'opening_line' => 'Good morning. What can I do for you?',
            ],
        ],
    ],
    '8-9' => [
        'description_vi' => 'Học sinh sẽ tập mô tả các thảm họa thiên nhiên như bão và lũ lụt, cùng cách để an toàn.',
        'description_en' => 'Students will practise describing natural disasters like storms and floods, and how to stay safe.',
        'patterns' => [
            0 => [
                'english' => 'There was a heavy storm last night.',
                'vietnamese' => 'Đêm qua có một cơn bão rất lớn.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'The flood destroyed many houses in the village.',
                'vietnamese' => 'Lũ lụt phá hủy nhiều ngôi nhà trong làng.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'We should stay inside when there is a typhoon.',
                'vietnamese' => 'Chúng ta nên ở trong nhà khi có bão.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'The rain was very heavy and the wind was strong.',
                'vietnamese' => 'Mưa rất to và gió rất mạnh.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'People had to leave their homes because of the flood.',
                'vietnamese' => 'Mọi người phải rời khỏi nhà vì lũ lụt.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'During a storm, do not go outside or use your phone.',
                'vietnamese' => 'Trong bão, đừng ra ngoài hoặc dùng điện thoại.',
                'note_vi' => 'Dùng \'do not\' hoặc \'don\'t\' để cảnh báo.',
            ],
            6 => [
                'english' => 'The disaster happened at midnight and scared everyone.',
                'vietnamese' => 'Thảm họa xảy ra lúc nửa đêm và làm mọi người sợ hãi.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'We need to prepare food and water before the typhoon comes.',
                'vietnamese' => 'Chúng ta cần chuẩn bị thức ăn và nước trước khi bão đến.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'The government helped the people after the natural disaster.',
                'vietnamese' => 'Chính phủ giúp đỡ người dân sau thảm họa thiên nhiên.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Lightning and thunder are dangerous, so stay away from trees.',
                'vietnamese' => 'Chớp và sấm rất nguy hiểm, nên tránh xa cây cối.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking about a recent storm',
                'title_vi' => 'Nói chuyện về một cơn bão vừa qua',
                'situation_vi' => 'Bạn của em vừa trải qua một cơn bão lớn ở nhà. Em muốn hỏi bạn về những gì đã xảy ra và bạn có an toàn không.',
                'situation_en' => 'Your friend just experienced a big storm at home. You want to ask your friend what happened and if they are safe.',
                'ai_role' => 'Your friend who lived through the storm',
                'student_role' => 'A concerned friend asking questions',
                'opening_line' => 'Hi! I heard there was a terrible storm at your house yesterday. Are you okay?',
            ],
            1 => [
                'title_en' => 'Learning disaster safety tips',
                'title_vi' => 'Học những mẹo an toàn khi có thảm họa',
                'situation_vi' => 'Thầy cô giáo đang dạy lớp về cách an toàn khi có bão hoặc lũ lụt. Em là học sinh và muốn biết những việc nên làm và không nên làm.',
                'situation_en' => 'Your teacher is teaching the class about safety during storms and floods. You are a student who wants to know what to do and what not to do.',
                'ai_role' => 'Your teacher explaining disaster safety',
                'student_role' => 'A student asking for safety advice',
                'opening_line' => 'Class, today we will learn how to stay safe when a typhoon or flood comes. First, tell me—what should you do when you see lightning?',
            ],
        ],
    ],
    '8-10' => [
        'description_vi' => 'Học sinh luyện tập dự đoán và mô tả cách con người sẽ giao tiếp trong tương lai.',
        'description_en' => 'Students practise predicting and describing how people will communicate in the future.',
        'patterns' => [
            0 => [
                'english' => 'In the future, people will use hologram phones to talk to each other.',
                'vietnamese' => 'Trong tương lai, mọi người sẽ dùng điện thoại hologram để nói chuyện với nhau.',
                'note_vi' => 'Dùng \'will + V\' để nói về dự đoán tương lai',
            ],
            1 => [
                'english' => 'I think robots will help us send messages faster.',
                'vietnamese' => 'Tôi nghĩ rằng robot sẽ giúp chúng ta gửi tin nhắn nhanh hơn.',
                'note_vi' => 'Dùng \'I think + will\' để nói ý kiến về tương lai',
            ],
            2 => [
                'english' => 'People won\'t need to write letters anymore because technology will be very advanced.',
                'vietnamese' => 'Mọi người sẽ không cần viết thư nữa vì công nghệ sẽ rất tiên tiến.',
                'note_vi' => 'Dùng \'won\'t\' (will not) để nói điều sẽ không xảy ra',
            ],
            3 => [
                'english' => 'Maybe we will communicate with our brains in the future.',
                'vietnamese' => 'Có thể trong tương lai chúng ta sẽ giao tiếp bằng não bộ.',
                'note_vi' => 'Dùng \'Maybe\' để nói về khả năng có thể xảy ra',
            ],
            4 => [
                'english' => 'Do you think people will still use smartphones in 2050?',
                'vietnamese' => 'Bạn có nghĩ rằng mọi người sẽ vẫn dùng điện thoại thông minh vào năm 2050 không?',
                'note_vi' => 'Dùng \'Do you think + will\' để hỏi ý kiến về tương lai',
            ],
            5 => [
                'english' => 'I believe video calls will become more popular than voice calls.',
                'vietnamese' => 'Tôi tin rằng gọi video sẽ trở nên phổ biến hơn cuộc gọi thoại.',
                'note_vi' => 'Dùng \'I believe\' để nói ý kiến chắc chắn hơn',
            ],
            6 => [
                'english' => 'Virtual reality will allow us to meet friends without leaving home.',
                'vietnamese' => 'Thực tế ảo sẽ cho phép chúng ta gặp bạn bè mà không cần rời khỏi nhà.',
                'note_vi' => 'Dùng \'will allow\' để nói về khả năng trong tương lai',
            ],
            7 => [
                'english' => 'In my opinion, artificial intelligence will translate languages instantly.',
                'vietnamese' => 'Theo ý kiến của tôi, trí tuệ nhân tạo sẽ dịch ngôn ngữ tức thì.',
                'note_vi' => 'Dùng \'In my opinion\' để bắt đầu ý kiến cá nhân',
            ],
            8 => [
                'english' => 'People will probably use brain chips to send thoughts to each other.',
                'vietnamese' => 'Mọi người có lẽ sẽ dùng chip não để gửi suy nghĩ cho nhau.',
                'note_vi' => 'Dùng \'probably\' để nói về điều có khả năng xảy ra',
            ],
            9 => [
                'english' => 'I don\'t think emails will disappear completely in the future.',
                'vietnamese' => 'Tôi không nghĩ rằng email sẽ biến mất hoàn toàn trong tương lai.',
                'note_vi' => 'Dùng \'I don\'t think + will\' để nói điều không chắc chắn',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Discussing Future Communication Technology',
                'title_vi' => 'Thảo luận về công nghệ giao tiếp trong tương lai',
                'situation_vi' => 'Bạn và bạn cùng lớp đang nói chuyện về cách mọi người sẽ giao tiếp trong 50 năm tới. Cả hai đều có những dự đoán khác nhau về công nghệ tương lai.',
                'situation_en' => 'You and your classmate are talking about how people will communicate in 50 years. You both have different predictions about future technology.',
                'ai_role' => 'A classmate named Minh',
                'student_role' => 'A student discussing future communication',
                'opening_line' => 'Hey, do you think people will still use phones like we do today?',
            ],
            1 => [
                'title_en' => 'Interview about Future Communication',
                'title_vi' => 'Phỏng vấn về giao tiếp tương lai',
                'situation_vi' => 'Một nhà báo trẻ đang phỏng vấn bạn về dự đoán của bạn về giao tiếp trong tương lai. Bạn cần trả lời các câu hỏi và giải thích ý kiến của mình.',
                'situation_en' => 'A young reporter is interviewing you about your predictions for future communication. You need to answer questions and explain your ideas.',
                'ai_role' => 'A young reporter for a school magazine',
                'student_role' => 'A student being interviewed about future technology',
                'opening_line' => 'Thank you for talking with me today. What do you think will be the biggest change in how we communicate?',
            ],
        ],
    ],
    '8-11' => [
        'description_vi' => 'Học sinh sẽ luyện tập nói về các phát minh, công nghệ và cách chúng thay đổi cuộc sống hàng ngày.',
        'description_en' => 'Students will practise talking about inventions, technology, and how they change our daily lives.',
        'patterns' => [
            0 => [
                'english' => 'The smartphone has changed how we communicate.',
                'vietnamese' => 'Điện thoại thông minh đã thay đổi cách chúng ta giao tiếp.',
                'note_vi' => 'Dùng \'has changed\' để nói về ảnh hưởng từ quá khứ đến hiện tại.',
            ],
            1 => [
                'english' => 'Electric cars are better for the environment.',
                'vietnamese' => 'Ô tô điện tốt hơn cho môi trường.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'What do you use the internet for?',
                'vietnamese' => 'Bạn dùng internet để làm gì?',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'I think artificial intelligence will help doctors in the future.',
                'vietnamese' => 'Tôi nghĩ trí tuệ nhân tạo sẽ giúp bác sĩ trong tương lai.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Robots can do dangerous jobs instead of people.',
                'vietnamese' => 'Robot có thể làm những công việc nguy hiểm thay cho con người.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'The invention of the light bulb made life easier.',
                'vietnamese' => 'Phát minh bóng đèn đã làm cuộc sống dễ dàng hơn.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Do you think technology is good or bad?',
                'vietnamese' => 'Bạn nghĩ công nghệ là tốt hay xấu?',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Social media helps us stay connected with friends.',
                'vietnamese' => 'Mạng xã hội giúp chúng ta kết nối với bạn bè.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Computers have made studying more interesting.',
                'vietnamese' => 'Máy tính đã làm cho việc học thú vị hơn.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'In the future, we will have more advanced technology.',
                'vietnamese' => 'Trong tương lai, chúng ta sẽ có công nghệ tiên tiến hơn.',
                'note_vi' => 'Dùng \'will have\' để nói về dự đoán tương lai.',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Discussing a new invention',
                'title_vi' => 'Thảo luận về một phát minh mới',
                'situation_vi' => 'Bạn và bạn cùng lớp đang nói chuyện về một phát minh công nghệ mới mà các bạn vừa học ở lớp. Bạn muốn biết bạn nghĩ gì về phát minh đó.',
                'situation_en' => 'You and your classmate are talking about a new technology invention you just learned about in class. You want to know what your friend thinks about it.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A student who is curious about technology',
                'opening_line' => 'Have you heard about the new invention we learned about today? What do you think about it?',
            ],
            1 => [
                'title_en' => 'Talking about how technology changed your life',
                'title_vi' => 'Nói về cách công nghệ thay đổi cuộc sống của bạn',
                'situation_vi' => 'Bạn đang phỏng vấn một người lớn tuổi về cách công nghệ đã thay đổi cuộc sống của họ. Bạn hỏi họ về những thay đổi từ quá khứ đến hiện tại.',
                'situation_en' => 'You are interviewing an older person about how technology has changed their life. You ask them about changes from the past to now.',
                'ai_role' => 'An older person (parent or grandparent)',
                'student_role' => 'A student doing a school interview',
                'opening_line' => 'Can you tell me how technology has changed your life? What was different when you were young?',
            ],
        ],
    ],
    '8-12' => [
        'description_vi' => 'Học sinh luyện tập nói về các hành tinh, vũ trụ và khả năng có sự sống trên những nơi khác.',
        'description_en' => 'Students practise talking about planets, space and the possibility of life in other places.',
        'patterns' => [
            0 => [
                'english' => 'Do you think there is life on Mars?',
                'vietnamese' => 'Bạn có nghĩ rằng có sự sống trên sao Hỏa không?',
                'note_vi' => 'Dùng \'Do you think\' để hỏi ý kiến của ai đó.',
            ],
            1 => [
                'english' => 'I think there might be water on some planets.',
                'vietnamese' => 'Tôi nghĩ rằng có thể có nước trên một số hành tinh.',
                'note_vi' => '\'might be\' = có thể có, không chắc chắn.',
            ],
            2 => [
                'english' => 'What is the temperature like on Venus?',
                'vietnamese' => 'Nhiệt độ trên sao Kim như thế nào?',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Scientists say that planet is too hot for humans.',
                'vietnamese' => 'Các nhà khoa học nói rằng hành tinh đó quá nóng cho con người.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'If we lived on Jupiter, we would need special suits.',
                'vietnamese' => 'Nếu chúng ta sống trên sao Mộc, chúng ta sẽ cần những bộ đồ đặc biệt.',
                'note_vi' => 'Câu điều kiện: if + past, would + verb.',
            ],
            5 => [
                'english' => 'Aliens might look very different from us.',
                'vietnamese' => 'Những sinh vật ngoài hành tinh có thể trông rất khác với chúng ta.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'The Moon is closer to Earth than any other planet.',
                'vietnamese' => 'Mặt Trăng gần Trái Đất hơn bất kỳ hành tinh nào khác.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'How long does it take to travel to space?',
                'vietnamese' => 'Mất bao lâu để du hành vào vũ trụ?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I would like to be an astronaut and explore other planets.',
                'vietnamese' => 'Tôi muốn trở thành một phi hành gia và khám phá các hành tinh khác.',
                'note_vi' => '\'would like to\' = muốn, thích.',
            ],
            9 => [
                'english' => 'Some scientists believe that life exists somewhere in space.',
                'vietnamese' => 'Một số nhà khoa học tin rằng sự sống tồn tại ở đâu đó trong vũ trụ.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Space Museum Visit',
                'title_vi' => 'Chuyến thăm Bảo tàng Vũ trụ',
                'situation_vi' => 'Bạn và một người bạn đang xem triển lãm về các hành tinh tại bảo tàng. Người bạn hỏi bạn những câu hỏi về sao Hỏa, sao Kim và khả năng có sự sống trên đó.',
                'situation_en' => 'You and a friend are looking at an exhibition about planets at a museum. Your friend asks you questions about Mars, Venus and whether life could exist there.',
                'ai_role' => 'Your friend',
                'student_role' => 'Museum visitor',
                'opening_line' => 'Look at this! Do you think there is really life on Mars?',
            ],
            1 => [
                'title_en' => 'School Science Project Discussion',
                'title_vi' => 'Thảo luận Dự án Khoa học ở Trường',
                'situation_vi' => 'Bạn và bạn cùng nhóm đang chuẩn bị một bài thuyết trình về hành tinh và sự sống ngoài Trái Đất. Bạn thảo luận về những hành tinh nào có thể có sự sống và tại sao.',
                'situation_en' => 'You and your group partner are preparing a presentation about planets and life beyond Earth. You discuss which planets might have life and why.',
                'ai_role' => 'Your group partner',
                'student_role' => 'Student preparing the project',
                'opening_line' => 'For our project, which planet should we focus on? Do you think there could be life there?',
            ],
        ],
    ],
    '9-1' => [
        'description_vi' => 'Học sinh thực hành giới thiệu khu vực của mình và các nghề thủ công truyền thống địa phương.',
        'description_en' => 'Students practise introducing their area and its traditional crafts to visitors.',
        'patterns' => [
            0 => [
                'english' => 'My village is famous for silk weaving.',
                'vietnamese' => 'Làng tôi nổi tiếng vì dệt lụa.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'We have been making pottery here for over 200 years.',
                'vietnamese' => 'Chúng tôi đã làm gốm ở đây hơn 200 năm.',
                'note_vi' => 'Dùng \'for + thời gian\' để nói về thời gian kéo dài.',
            ],
            2 => [
                'english' => 'The craftspeople use traditional methods to create their products.',
                'vietnamese' => 'Những người thợ sử dụng phương pháp truyền thống để tạo ra sản phẩm của họ.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'You can visit the workshop and watch the artisans at work.',
                'vietnamese' => 'Bạn có thể ghé thăm xưởng và xem những người thợ làm việc.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'Our community grows rice and vegetables in the surrounding fields.',
                'vietnamese' => 'Cộng đồng của chúng tôi trồng lúa và rau quanh các cánh đồng xung quanh.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'This craft is passed down from parents to children.',
                'vietnamese' => 'Nghề thủ công này được truyền từ cha mẹ sang con cái.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'The market sells handmade items at reasonable prices, from 50,000 to 500,000 dong.',
                'vietnamese' => 'Chợ bán các sản phẩm thủ công với giá hợp lý, từ 50.000 đến 500.000 đồng.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Many tourists come here to buy souvenirs and learn about our culture.',
                'vietnamese' => 'Nhiều du khách đến đây để mua quà lưu niệm và tìm hiểu về văn hóa của chúng tôi.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'The local government supports artisans by providing training and materials.',
                'vietnamese' => 'Chính quyền địa phương hỗ trợ những người thợ bằng cách cung cấp đào tạo và vật liệu.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I am proud of my community\'s traditions and want to preserve them.',
                'vietnamese' => 'Tôi tự hào về truyền thống của cộng đồng mình và muốn bảo tồn chúng.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Welcoming a tourist to your village',
                'title_vi' => 'Chào đón du khách đến làng của bạn',
                'situation_vi' => 'Một du khách nước ngoài vừa đến làng của bạn. Bạn muốn giới thiệu khu vực này và các nghề thủ công truyền thống.',
                'situation_en' => 'A foreign tourist has just arrived at your village. You want to introduce your area and its traditional crafts.',
                'ai_role' => 'A curious tourist visiting for the first time',
                'student_role' => 'A local teenager showing them around',
                'opening_line' => 'Hello! This is my village. What would you like to know about it?',
            ],
            1 => [
                'title_en' => 'Explaining a traditional craft to a friend',
                'title_vi' => 'Giải thích một nghề thủ công truyền thống cho bạn',
                'situation_vi' => 'Bạn của bạn từ thành phố đến thăm. Bạn muốn cho họ thấy cách làm một sản phẩm thủ công địa phương và kể về lịch sử của nó.',
                'situation_en' => 'Your friend from the city is visiting. You want to show them how a local craft is made and tell them about its history.',
                'ai_role' => 'A friend from the city who is interested but doesn\'t know much',
                'student_role' => 'A local teenager explaining the craft',
                'opening_line' => 'Wow, what is this place? I\'ve never seen anything like it before!',
            ],
        ],
    ],
    '9-2' => [
        'description_vi' => 'Học sinh luyện tập nói về những ưu điểm và khó khăn của cuộc sống thành thị.',
        'description_en' => 'Students practise talking about the advantages and disadvantages of city life.',
        'patterns' => [
            0 => [
                'english' => 'The city has many job opportunities.',
                'vietnamese' => 'Thành phố có nhiều cơ hội việc làm.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'Living in the city is convenient because there are shops and restaurants everywhere.',
                'vietnamese' => 'Sống ở thành phố rất tiện vì có cửa hàng và nhà hàng ở khắp nơi.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'The traffic is very heavy during rush hour.',
                'vietnamese' => 'Giao thông rất tắc nghẽn vào giờ cao điểm.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'City life is exciting, but it can be stressful.',
                'vietnamese' => 'Cuộc sống thành phố rất hấp dẫn, nhưng có thể gây căng thẳng.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'The air pollution in the city is a serious problem.',
                'vietnamese' => 'Ô nhiễm không khí ở thành phố là một vấn đề nghiêm trọng.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'I like the city because I can go to cinemas and museums.',
                'vietnamese' => 'Tôi thích thành phố vì tôi có thể đi xem phim và bảo tàng.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'The cost of living in the city is very high.',
                'vietnamese' => 'Chi phí sinh hoạt ở thành phố rất cao.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Public transport in the city is fast and reliable.',
                'vietnamese' => 'Giao thông công cộng ở thành phố nhanh và đáng tin cậy.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'One disadvantage is that there is too much noise and crowding.',
                'vietnamese' => 'Một nhược điểm là có quá nhiều tiếng ồn và đông đúc.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'The city offers many entertainment and education options.',
                'vietnamese' => 'Thành phố cung cấp nhiều lựa chọn về giải trí và giáo dục.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Comparing City and Countryside',
                'title_vi' => 'So sánh thành phố và nông thôn',
                'situation_vi' => 'Bạn và một người bạn đang thảo luận về việc sống ở thành phố Hà Nội so với sống ở nông thôn. Bạn muốn biết bạn của bạn thích ở đâu hơn và tại sao.',
                'situation_en' => 'You and a friend are discussing living in Hanoi city compared to living in the countryside. You want to know which place your friend prefers and why.',
                'ai_role' => 'Your friend who recently moved to the city',
                'student_role' => 'A student asking about city life',
                'opening_line' => 'I just moved to Hanoi last month. Do you want to hear about my new life here?',
            ],
            1 => [
                'title_en' => 'Discussing City Problems',
                'title_vi' => 'Thảo luận về vấn đề của thành phố',
                'situation_vi' => 'Bạn đang nói chuyện với một người lớn tuổi hơn về những vấn đề của cuộc sống thành thị. Người đó hỏi bạn nghĩ gì về ô nhiễm, giao thông, và giá cả ở thành phố.',
                'situation_en' => 'You are talking to an older person about the problems of city life. They ask you what you think about pollution, traffic, and prices in the city.',
                'ai_role' => 'An adult asking about city problems',
                'student_role' => 'A student giving your opinion',
                'opening_line' => 'I think city life has some real problems. What do you think is the biggest challenge?',
            ],
        ],
    ],
    '9-3' => [
        'description_vi' => 'Học sinh luyện tập nói về thói quen ăn uống, ngủ và sức khỏe tâm lý của tuổi teen.',
        'description_en' => 'Students practise talking about eating habits, sleep and mental health for teenagers.',
        'patterns' => [
            0 => [
                'english' => 'I try to eat more vegetables and less junk food.',
                'vietnamese' => 'Tôi cố gắng ăn nhiều rau hơn và ít đồ ăn vặt hơn.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'Getting enough sleep helps me focus at school.',
                'vietnamese' => 'Ngủ đủ giúp tôi tập trung ở trường.',
                'note_vi' => 'Dùng \'enough\' khi nói về lượng cần thiết',
            ],
            2 => [
                'english' => 'I feel stressed when I have too much homework.',
                'vietnamese' => 'Tôi cảm thấy căng thẳng khi có quá nhiều bài tập về nhà.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Drinking water is better than drinking sugary drinks.',
                'vietnamese' => 'Uống nước tốt hơn uống nước có đường.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I should go to bed earlier to get more rest.',
                'vietnamese' => 'Tôi nên đi ngủ sớm hơn để nghỉ ngơi nhiều hơn.',
                'note_vi' => 'Dùng \'should\' để đưa ra lời khuyên',
            ],
            5 => [
                'english' => 'Talking to my friends helps me feel better.',
                'vietnamese' => 'Nói chuyện với bạn bè giúp tôi cảm thấy tốt hơn.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I eat a balanced diet with rice, protein and vegetables.',
                'vietnamese' => 'Tôi ăn chế độ ăn cân bằng với cơm, protein và rau.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Exercise makes me feel happier and more energetic.',
                'vietnamese' => 'Tập thể dục làm tôi cảm thấy vui vẻ và năng động hơn.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I avoid eating fast food because it is unhealthy.',
                'vietnamese' => 'Tôi tránh ăn đồ ăn nhanh vì nó không tốt cho sức khỏe.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'When I feel sad, I listen to music or spend time with family.',
                'vietnamese' => 'Khi tôi cảm thấy buồn, tôi nghe nhạc hoặc dành thời gian với gia đình.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Talking to a school counselor about stress',
                'title_vi' => 'Nói chuyện với cô tư vấn ở trường về căng thẳng',
                'situation_vi' => 'Bạn là một học sinh lớp 9 cảm thấy rất căng thẳng vì bài tập và kỳ thi sắp tới. Bạn đến gặp cô tư vấn ở trường để tìm lời khuyên.',
                'situation_en' => 'You are a Grade 9 student feeling very stressed about homework and upcoming exams. You visit the school counselor for advice.',
                'ai_role' => 'School counselor',
                'student_role' => 'Student',
                'opening_line' => 'Hello! I can see you look worried. Tell me, what is making you feel stressed?',
            ],
            1 => [
                'title_en' => 'Discussing healthy eating with a friend',
                'title_vi' => 'Thảo luận về ăn uống lành mạnh với bạn',
                'situation_vi' => 'Bạn và bạn cùng lớp đang ngồi ăn trưa ở trường. Bạn muốn khuyến khích bạn ấy ăn những thứ tốt cho sức khỏe thay vì chỉ ăn đồ ăn vặt.',
                'situation_en' => 'You and your classmate are sitting eating lunch at school. You want to encourage them to eat healthier food instead of just snacks.',
                'ai_role' => 'Your classmate',
                'student_role' => 'You',
                'opening_line' => 'Hey, you always bring the same snacks for lunch. Don\'t you want to try something healthier?',
            ],
        ],
    ],
    '9-4' => [
        'description_vi' => 'Học sinh luyện tập kể chuyện về quá khứ và so sánh với hiện tại.',
        'description_en' => 'Students practise telling stories about the past and comparing with the present.',
        'patterns' => [
            0 => [
                'english' => 'When I was younger, I used to play football every day.',
                'vietnamese' => 'Khi tôi còn nhỏ, tôi thường chơi bóng đá mỗi ngày.',
                'note_vi' => 'Dùng \'used to\' để nói về thói quen trong quá khứ.',
            ],
            1 => [
                'english' => 'I remember my grandmother making bánh chưng for Tết.',
                'vietnamese' => 'Tôi nhớ bà tôi làm bánh chưng cho Tết.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'Back then, there were no smartphones, so we played outside.',
                'vietnamese' => 'Hồi đó không có điện thoại thông minh, nên chúng tôi chơi ngoài trời.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'My village has changed a lot since I was a child.',
                'vietnamese' => 'Làng tôi đã thay đổi rất nhiều kể từ khi tôi còn bé.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'In the past, my parents didn\'t allow me to stay up late.',
                'vietnamese' => 'Trước đây, bố mẹ tôi không cho tôi thức khuya.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'I used to be afraid of the dark, but now I\'m not.',
                'vietnamese' => 'Tôi từng sợ bóng tối, nhưng bây giờ tôi không sợ nữa.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'My best friend and I spent all our time at the lake.',
                'vietnamese' => 'Tôi và bạn thân nhất của tôi dành tất cả thời gian ở hồ.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Nowadays, I study much harder than I did in primary school.',
                'vietnamese' => 'Hiện nay, tôi học chăm chỉ hơn nhiều so với khi học tiểu học.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Five years ago, my family moved to Hà Nội from the countryside.',
                'vietnamese' => 'Năm năm trước, gia đình tôi chuyển đến Hà Nội từ nông thôn.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'I still remember the day I first came to this school.',
                'vietnamese' => 'Tôi vẫn nhớ ngày tôi lần đầu tiên đến trường này.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Sharing childhood memories with a friend',
                'title_vi' => 'Chia sẻ ký ức tuổi thơ với bạn',
                'situation_vi' => 'Bạn của bạn hỏi bạn về những gì bạn làm khi còn nhỏ. Bạn kể cho bạn ấy nghe về những hoạt động yêu thích của bạn hồi đó.',
                'situation_en' => 'Your friend asks you about what you did when you were younger. You tell your friend about your favourite activities back then.',
                'ai_role' => 'Your classmate',
                'student_role' => 'Yourself',
                'opening_line' => 'Hey, I was looking at old photos yesterday. What did you like to do when you were a kid?',
            ],
            1 => [
                'title_en' => 'Comparing life now with life in the past',
                'title_vi' => 'So sánh cuộc sống bây giờ với quá khứ',
                'situation_vi' => 'Một người lớn hỏi bạn rằng cuộc sống của bạn đã thay đổi như thế nào kể từ khi bạn còn nhỏ. Bạn so sánh những điều bạn làm trước đây với những gì bạn làm bây giờ.',
                'situation_en' => 'An adult asks you how your life has changed since you were younger. You compare what you used to do with what you do now.',
                'ai_role' => 'Your uncle or aunt',
                'student_role' => 'Yourself',
                'opening_line' => 'I remember you used to love playing in the garden. Do you still play outside as much as you did before?',
            ],
        ],
    ],
    '9-5' => [
        'description_vi' => 'Học sinh luyện tập kể lại những trải nghiệm đáng nhớ của mình bằng tiếng Anh.',
        'description_en' => 'Students practise telling people about memorable experiences in English.',
        'patterns' => [
            0 => [
                'english' => 'Last summer, I went to Da Nang with my family.',
                'vietnamese' => 'Hè năm ngoái, tôi đã đi Đà Nẵng với gia đình.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'It was an amazing experience because we saw beautiful beaches.',
                'vietnamese' => 'Đó là một trải nghiệm tuyệt vời vì chúng tôi đã thấy những bãi biển đẹp.',
                'note_vi' => 'Dùng \'because\' để giải thích lý do tại sao trải nghiệm đó đặc biệt.',
            ],
            2 => [
                'english' => 'I will never forget the day we climbed Fansipan mountain.',
                'vietnamese' => 'Tôi sẽ không bao giờ quên ngày chúng tôi leo núi Fansipan.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'The most exciting part was when we tried local food at the night market.',
                'vietnamese' => 'Phần thú vị nhất là khi chúng tôi thử đồ ăn địa phương ở chợ đêm.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I felt nervous at first, but then I became more confident.',
                'vietnamese' => 'Lúc đầu tôi cảm thấy lo lắng, nhưng sau đó tôi tự tin hơn.',
                'note_vi' => 'Dùng \'but\' để nối hai cảm xúc khác nhau.',
            ],
            5 => [
                'english' => 'My friends and I had so much fun playing beach volleyball.',
                'vietnamese' => 'Tôi và bạn bè đã vui rất nhiều khi chơi bóng chuyền bãi biển.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'This experience taught me to be braver and try new things.',
                'vietnamese' => 'Trải nghiệm này dạy tôi cách trở nên can đảm hơn và thử những điều mới.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'I spent 500,000 dong on souvenirs, but it was worth it.',
                'vietnamese' => 'Tôi đã tiêu 500.000 đồng cho quà lưu niệm, nhưng nó rất đáng giá.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'If I could go back, I would spend more time there.',
                'vietnamese' => 'Nếu tôi có thể quay lại, tôi sẽ dành nhiều thời gian hơn ở đó.',
                'note_vi' => 'Dùng \'If I could\' để nói về điều gì đó bạn muốn làm lại.',
            ],
            9 => [
                'english' => 'Have you ever had an experience like that before?',
                'vietnamese' => 'Bạn đã bao giờ có trải nghiệm như vậy trước đây không?',
                'note_vi' => 'Dùng \'Have you ever\' để hỏi về trải nghiệm của người khác.',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Sharing a school trip',
                'title_vi' => 'Chia sẻ về chuyến đi học tập',
                'situation_vi' => 'Bạn vừa trở về từ một chuyến đi học tập đến Hà Nội. Bạn gặp một người bạn và muốn kể cho họ nghe về trải nghiệm của mình.',
                'situation_en' => 'You just returned from a school trip to Hanoi. You meet a friend and want to tell them about your experience.',
                'ai_role' => 'A curious classmate',
                'student_role' => 'A student who went on the trip',
                'opening_line' => 'Hi! How was your trip to Hanoi? Tell me everything!',
            ],
            1 => [
                'title_en' => 'Talking about a memorable family moment',
                'title_vi' => 'Nói về một khoảnh khắc đáng nhớ với gia đình',
                'situation_vi' => 'Một người lạ (có thể là một người lớn) hỏi bạn về một trải nghiệm gia đình đáng nhớ. Bạn kể lại về lần đầu tiên bạn đi du lịch với gia đình.',
                'situation_en' => 'A stranger (perhaps an adult) asks you about a memorable family experience. You tell them about your first family trip.',
                'ai_role' => 'An adult asking about your experience',
                'student_role' => 'A student sharing a family memory',
                'opening_line' => 'You look happy today! Did something special happen recently?',
            ],
        ],
    ],
    '9-6' => [
        'description_vi' => 'Học sinh thực hành so sánh lối sống Việt Nam xưa và hiện nay bằng tiếng Anh.',
        'description_en' => 'Students practise comparing Vietnamese life in the past and present using English.',
        'patterns' => [
            0 => [
                'english' => 'In the past, people didn\'t have smartphones, but now they do.',
                'vietnamese' => 'Xưa kia, mọi người không có điện thoại thông minh, nhưng bây giờ họ có.',
                'note_vi' => 'Dùng \'didn\'t have\' cho quá khứ và \'do\' cho hiện tại để so sánh.',
            ],
            1 => [
                'english' => 'My grandmother used to walk to the market every day.',
                'vietnamese' => 'Bà tôi thường đi bộ đến chợ mỗi ngày.',
                'note_vi' => '\'Used to\' dùng cho thói quen xưa không còn nữa.',
            ],
            2 => [
                'english' => 'Families now spend more time on their phones than talking together.',
                'vietnamese' => 'Gia đình bây giờ dành nhiều thời gian cho điện thoại hơn là nói chuyện với nhau.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'People used to cook traditional food at home, but today many eat at restaurants.',
                'vietnamese' => 'Mọi người thường nấu ăn truyền thống ở nhà, nhưng hôm nay nhiều người ăn ở nhà hàng.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'In the past, children played outside more than they do now.',
                'vietnamese' => 'Xưa kia, trẻ em chơi ngoài trời nhiều hơn so với bây giờ.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'My parents didn\'t go to university, but I am studying now.',
                'vietnamese' => 'Bố mẹ tôi không đi học đại học, nhưng tôi đang học bây giờ.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Nowadays, young people prefer online shopping to going to the market.',
                'vietnamese' => 'Ngày nay, người trẻ thích mua sắm trực tuyến hơn là đi chợ.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'People used to have more free time because they didn\'t have so much work.',
                'vietnamese' => 'Mọi người thường có nhiều thời gian rảnh hơn vì họ không có nhiều công việc.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Before, families lived together in one house, but now many live separately.',
                'vietnamese' => 'Trước đây, gia đình sống cùng nhau trong một ngôi nhà, nhưng bây giờ nhiều gia đình sống riêng.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Traditional clothes are less common now than they were fifty years ago.',
                'vietnamese' => 'Quần áo truyền thống ít phổ biến bây giờ hơn là năm mươi năm trước.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Interviewing a Grandparent',
                'title_vi' => 'Phỏng vấn ông bà',
                'situation_vi' => 'Em đang phỏng vấn ông hoặc bà về cuộc sống xưa kia. Em muốn biết ông/bà thường làm gì, ăn gì, và chơi gì khi còn trẻ.',
                'situation_en' => 'You are interviewing your grandparent about life in the past. You want to know what they usually did, ate, and played when they were young.',
                'ai_role' => 'Grandparent',
                'student_role' => 'Grandchild',
                'opening_line' => 'Hello, dear. I\'m happy to tell you about the old days. What would you like to know?',
            ],
            1 => [
                'title_en' => 'Discussing Changes in Your Town',
                'title_vi' => 'Thảo luận về sự thay đổi trong thị trấn',
                'situation_vi' => 'Em và bạn đang nói chuyện về những thay đổi trong thị trấn của mình. Bạn hỏi em về những gì đã thay đổi từ xưa đến nay.',
                'situation_en' => 'You and your friend are talking about changes in your town. Your friend asks you about what has changed from the past to now.',
                'ai_role' => 'Friend',
                'student_role' => 'Student',
                'opening_line' => 'Hey! I heard your town has changed a lot. Can you tell me what\'s different now compared to before?',
            ],
        ],
    ],
    '9-7' => [
        'description_vi' => 'Học sinh sẽ luyện tập giới thiệu các kỳ quan thiên nhiên thế giới và chia sẻ lời khuyên khi du lịch đến những nơi này.',
        'description_en' => 'Students will practise introducing natural wonders of the world and sharing tips for visiting these amazing places.',
        'patterns' => [
            0 => [
                'english' => 'The Grand Canyon is one of the most beautiful natural wonders in the world.',
                'vietnamese' => 'Grand Canyon là một trong những kỳ quan thiên nhiên đẹp nhất trên thế giới.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'If you visit Niagara Falls, you should wear waterproof clothes because the water splashes everywhere.',
                'vietnamese' => 'Nếu bạn đến thác Niagara, bạn nên mặc quần áo chống nước vì nước bắn tung tóe khắp nơi.',
                'note_vi' => 'Dùng \'should\' để đưa ra lời khuyên',
            ],
            2 => [
                'english' => 'Mount Everest is the highest mountain on Earth, but it is very dangerous to climb.',
                'vietnamese' => 'Núi Everest là ngọn núi cao nhất trên Trái Đất, nhưng rất nguy hiểm khi leo.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'I recommend visiting the Great Barrier Reef in Australia because the coral and fish are incredible.',
                'vietnamese' => 'Tôi khuyên bạn nên đến Rạn san hô Great Barrier ở Úc vì san hô và cá rất tuyệt vời.',
                'note_vi' => 'Dùng \'I recommend\' để đưa ra gợi ý',
            ],
            4 => [
                'english' => 'When you go to Victoria Falls, bring a camera to take amazing photos of the waterfall.',
                'vietnamese' => 'Khi bạn đến thác Victoria, hãy mang theo máy ảnh để chụp những bức ảnh tuyệt vời của thác.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'The Sahara Desert is extremely hot during the day, so you need to drink plenty of water.',
                'vietnamese' => 'Sa mạc Sahara rất nóng vào ban ngày, vì vậy bạn cần uống nhiều nước.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Have you ever heard of the Northern Lights? They are beautiful green lights in the sky.',
                'vietnamese' => 'Bạn đã bao giờ nghe nói về Bắc Cực Quang chưa? Chúng là những ánh sáng xanh đẹp trên bầu trời.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'It takes about three days to trek to the bottom of the Grand Canyon.',
                'vietnamese' => 'Cần khoảng ba ngày để đi bộ xuống đáy Grand Canyon.',
                'note_vi' => 'Dùng \'takes\' để nói về thời gian',
            ],
            8 => [
                'english' => 'The best time to visit the Great Wall of China is in spring or autumn when the weather is mild.',
                'vietnamese' => 'Thời gian tốt nhất để đến Vạn Lý Trường Thành là vào mùa xuân hoặc mùa thu khi thời tiết dễ chịu.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Before visiting Angel Falls, you should check the weather forecast because heavy rain can make the roads dangerous.',
                'vietnamese' => 'Trước khi đến thác Angel Falls, bạn nên kiểm tra dự báo thời tiết vì mưa lớn có thể làm đường xá nguy hiểm.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Recommending a Natural Wonder',
                'title_vi' => 'Giới thiệu một kỳ quan thiên nhiên',
                'situation_vi' => 'Bạn và bạn của mình đang thảo luận về những nơi du lịch trong kỳ nghỉ hè. Bạn muốn giới thiệu cho bạn về một kỳ quan thiên nhiên mà bạn yêu thích.',
                'situation_en' => 'You and your friend are discussing holiday destinations for summer vacation. You want to introduce your friend to a natural wonder you love.',
                'ai_role' => 'Your friend',
                'student_role' => 'A student recommending a natural wonder',
                'opening_line' => 'Where do you want to go for summer vacation? I\'m looking for some ideas.',
            ],
            1 => [
                'title_en' => 'Giving Travel Tips for a Natural Wonder',
                'title_vi' => 'Cho lời khuyên du lịch cho một kỳ quan thiên nhiên',
                'situation_vi' => 'Bạn của bạn sắp đi du lịch đến một kỳ quan thiên nhiên nổi tiếng. Bạn muốn chia sẻ những lời khuyên hữu ích để giúp bạn có chuyến đi tốt.',
                'situation_en' => 'Your friend is about to travel to a famous natural wonder. You want to share helpful tips to make their trip better.',
                'ai_role' => 'Your friend who is planning a trip',
                'student_role' => 'A student giving travel advice',
                'opening_line' => 'I\'m going to visit Niagara Falls next month. Do you have any advice for me?',
            ],
        ],
    ],
    '9-8' => [
        'description_vi' => 'Học sinh luyện tập đặt phòng khách sạn, hỏi về các tour du lịch và mô tả chuyến đi.',
        'description_en' => 'Students practise booking a hotel room, asking about tours and describing a trip.',
        'patterns' => [
            0 => [
                'english' => 'Do you have any rooms available for three nights?',
                'vietnamese' => 'Bạn có phòng trống cho ba đêm không?',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'What is the price per night?',
                'vietnamese' => 'Giá phòng mỗi đêm là bao nhiêu?',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'I\'d like a room with a view of the sea.',
                'vietnamese' => 'Tôi muốn một phòng có tầm nhìn ra biển.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Does the tour include meals?',
                'vietnamese' => 'Tour này có bao gồm bữa ăn không?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'What time does the tour start in the morning?',
                'vietnamese' => 'Tour bắt đầu lúc mấy giờ sáng?',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'Last summer, I visited Ha Long Bay with my family.',
                'vietnamese' => 'Hè năm ngoái, tôi đã thăm Vịnh Hạ Long cùng gia đình.',
                'note_vi' => 'Dùng \'last summer\' để nói về quá khứ',
            ],
            6 => [
                'english' => 'The beaches were beautiful and the water was very clean.',
                'vietnamese' => 'Những bãi biển rất đẹp và nước biển rất sạch.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'We took lots of photos and had a wonderful time.',
                'vietnamese' => 'Chúng tôi chụp rất nhiều ảnh và có một thời gian tuyệt vời.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Is breakfast included in the room price?',
                'vietnamese' => 'Bữa sáng có được tính vào giá phòng không?',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Can you recommend a good tour to Sapa?',
                'vietnamese' => 'Bạn có thể giới thiệu một tour tốt đến Sa Pa không?',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Booking a hotel room',
                'title_vi' => 'Đặt phòng khách sạn',
                'situation_vi' => 'Bạn muốn đặt một phòng khách sạn ở Đà Nẵng cho kỳ nghỉ hè. Bạn gọi điện thoại đến lễ tân khách sạn để hỏi về giá phòng, tiện nghi và các dịch vụ.',
                'situation_en' => 'You want to book a hotel room in Da Nang for summer holiday. You call the hotel receptionist to ask about room prices, facilities and services.',
                'ai_role' => 'Hotel receptionist',
                'student_role' => 'Customer calling to book a room',
                'opening_line' => 'Good morning! Welcome to Sunrise Hotel. How can I help you today?',
            ],
            1 => [
                'title_en' => 'Asking about a tour and describing your trip',
                'title_vi' => 'Hỏi về tour du lịch và mô tả chuyến đi',
                'situation_vi' => 'Bạn đang nói chuyện với một hướng dẫn viên du lịch. Bạn muốn biết thêm chi tiết về tour Hà Nội ba ngày, và bạn cũng kể lại về chuyến du lịch tuyệt vời của bạn đến Huế vào tháng trước.',
                'situation_en' => 'You are talking to a tour guide. You want to know more details about a three-day Hanoi tour, and you also tell about your wonderful trip to Hue last month.',
                'ai_role' => 'Tour guide at a travel agency',
                'student_role' => 'Tourist interested in booking a tour',
                'opening_line' => 'Hi there! Are you interested in any of our tours? We have some great packages available.',
            ],
        ],
    ],
    '9-9' => [
        'description_vi' => 'Học sinh thực hành nói về các biến thể tiếng Anh trên thế giới và cách học tiếng Anh.',
        'description_en' => 'Students practise talking about different varieties of English around the world and how to learn English.',
        'patterns' => [
            0 => [
                'english' => 'People in Australia speak English differently from people in the UK.',
                'vietnamese' => 'Người ở Úc nói tiếng Anh khác với người ở Anh.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'American English and British English have different spellings and pronunciations.',
                'vietnamese' => 'Tiếng Anh Mỹ và tiếng Anh Anh có cách viết và cách phát âm khác nhau.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'I find it easier to understand American English because I watch American films.',
                'vietnamese' => 'Tôi thấy dễ hiểu tiếng Anh Mỹ hơn vì tôi xem phim Mỹ.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Many people learn English as a second language in countries like India and Singapore.',
                'vietnamese' => 'Nhiều người học tiếng Anh như ngôn ngữ thứ hai ở các nước như Ấn Độ và Singapore.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'The accent in Canadian English is similar to American English.',
                'vietnamese' => 'Giọng tiếng Anh Canada tương tự như tiếng Anh Mỹ.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'I want to improve my English by listening to English songs and podcasts.',
                'vietnamese' => 'Tôi muốn cải thiện tiếng Anh của mình bằng cách nghe nhạc và podcast tiếng Anh.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'English is spoken in over 100 countries around the world.',
                'vietnamese' => 'Tiếng Anh được nói ở hơn 100 quốc gia trên thế giới.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Which variety of English do you prefer to learn, British or American?',
                'vietnamese' => 'Bạn thích học biến thể tiếng Anh nào hơn, tiếng Anh Anh hay tiếng Anh Mỹ?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Learning English helps me communicate with people from different countries.',
                'vietnamese' => 'Học tiếng Anh giúp tôi giao tiếp với những người từ các nước khác nhau.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'Some English words are pronounced differently in different English-speaking countries.',
                'vietnamese' => 'Một số từ tiếng Anh được phát âm khác nhau ở các nước nói tiếng Anh khác nhau.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Discussing English varieties at school',
                'title_vi' => 'Thảo luận về các biến thể tiếng Anh ở trường',
                'situation_vi' => 'Bạn và bạn cùng lớp đang thảo luận về các cách nói tiếng Anh khác nhau mà các bạn nghe được từ phim, nhạc và video trực tuyến. Các bạn muốn tìm hiểu xem nên học biến thể nào.',
                'situation_en' => 'You and your classmate are discussing different ways of speaking English that you hear from films, music and videos online. You want to find out which variety you should learn.',
                'ai_role' => 'Your classmate',
                'student_role' => 'You',
                'opening_line' => 'Hey, have you noticed that people speak English differently in different countries?',
            ],
            1 => [
                'title_en' => 'Asking a language teacher about English varieties',
                'title_vi' => 'Hỏi giáo viên tiếng Anh về các biến thể tiếng Anh',
                'situation_vi' => 'Bạn đang gặp giáo viên tiếng Anh của mình sau giờ học. Bạn muốn hỏi về sự khác biệt giữa tiếng Anh Mỹ và tiếng Anh Anh, và cách học tiếng Anh hiệu quả nhất.',
                'situation_en' => 'You are meeting your English teacher after class. You want to ask about the differences between American and British English, and the best way to learn English.',
                'ai_role' => 'Your English teacher',
                'student_role' => 'You',
                'opening_line' => 'Good afternoon! Do you have a few minutes to answer some questions about English?',
            ],
        ],
    ],
    '9-10' => [
        'description_vi' => 'Học sinh luyện tập nói về các tài nguyên thiên nhiên, khí hậu và cách bảo vệ Trái Đất.',
        'description_en' => 'Students practise talking about natural resources, climate and ways to protect Earth.',
        'patterns' => [
            0 => [
                'english' => 'We need to save water because it\'s becoming scarce.',
                'vietnamese' => 'Chúng ta cần tiết kiệm nước vì nó đang trở nên khan hiếm.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'Burning fossil fuels causes air pollution and climate change.',
                'vietnamese' => 'Đốt nhiên liệu hóa thạch gây ô nhiễm không khí và thay đổi khí hậu.',
                'note_vi' => 'fossil fuels = nhiên liệu hóa thạch (dầu, than, khí đốt)',
            ],
            2 => [
                'english' => 'If we don\'t protect forests, many animals will lose their homes.',
                'vietnamese' => 'Nếu chúng ta không bảo vệ rừng, nhiều động vật sẽ mất nhà cửa.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'Recycling plastic helps reduce waste and protects the environment.',
                'vietnamese' => 'Tái chế nhựa giúp giảm chất thải và bảo vệ môi trường.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'The temperature is rising because of greenhouse gases.',
                'vietnamese' => 'Nhiệt độ đang tăng vì các khí nhà kính.',
                'note_vi' => 'greenhouse gases = khí nhà kính (CO2, methane...)',
            ],
            5 => [
                'english' => 'We should use renewable energy like solar and wind power.',
                'vietnamese' => 'Chúng ta nên sử dụng năng lượng tái tạo như năng lượng mặt trời và gió.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Ocean pollution is killing fish and other sea creatures.',
                'vietnamese' => 'Ô nhiễm đại dương đang giết cá và các sinh vật biển khác.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Everyone can help by using less electricity and driving less.',
                'vietnamese' => 'Mọi người có thể giúp bằng cách sử dụng ít điện hơn và lái xe ít hơn.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'Soil is important for growing food, so we must protect it.',
                'vietnamese' => 'Đất rất quan trọng để trồng lương thực, vì vậy chúng ta phải bảo vệ nó.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'If the ice at the poles melts, sea levels will rise and flood cities.',
                'vietnamese' => 'Nếu băng ở các cực tan chảy, mực nước biển sẽ dâng cao và ngập lụt các thành phố.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'School environmental club meeting',
                'title_vi' => 'Cuộc họp câu lạc bộ môi trường của trường',
                'situation_vi' => 'Bạn tham gia câu lạc bộ bảo vệ môi trường ở trường. Thầy/cô giáo đang hỏi các thành viên về những vấn đề môi trường mà họ quan tâm.',
                'situation_en' => 'You are in your school\'s environmental club. Your teacher is asking members about environmental problems they care about.',
                'ai_role' => 'Teacher leading the club meeting',
                'student_role' => 'Club member',
                'opening_line' => 'Good afternoon, everyone. Today I want to hear from you—what environmental problem worries you most?',
            ],
            1 => [
                'title_en' => 'Discussing climate change with a friend',
                'title_vi' => 'Thảo luận về biến đổi khí hậu với bạn',
                'situation_vi' => 'Bạn và bạn của mình đang xem một bộ phim tài liệu về biến đổi khí hậu. Bạn bè của bạn muốn biết bạn nghĩ gì về vấn đề này.',
                'situation_en' => 'You and your friend are watching a documentary about climate change. Your friend wants to know what you think about it.',
                'ai_role' => 'Your friend',
                'student_role' => 'Student watching the film',
                'opening_line' => 'This film is really scary. Do you think climate change is a big problem for Vietnam?',
            ],
        ],
    ],
    '9-11' => [
        'description_vi' => 'Học sinh luyện tập nói về các thiết bị điện tử, cách sử dụng chúng và tác động của chúng đến cuộc sống.',
        'description_en' => 'Students practise talking about electronic devices, how to use them, and their effects on life.',
        'patterns' => [
            0 => [
                'english' => 'I use my smartphone to check social media every day.',
                'vietnamese' => 'Tôi dùng điện thoại thông minh để kiểm tra mạng xã hội mỗi ngày.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'This laptop is very useful for doing homework and watching videos.',
                'vietnamese' => 'Chiếc laptop này rất hữu ích để làm bài tập và xem video.',
                'note_vi' => null,
            ],
            2 => [
                'english' => 'How often do you use a tablet?',
                'vietnamese' => 'Bạn sử dụng máy tính bảng bao lâu một lần?',
                'note_vi' => 'Dùng \'how often\' để hỏi tần suất',
            ],
            3 => [
                'english' => 'Using headphones for too long can damage your ears.',
                'vietnamese' => 'Sử dụng tai nghe quá lâu có thể làm hỏng tai của bạn.',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'My parents think I spend too much time on electronic devices.',
                'vietnamese' => 'Bố mẹ tôi nghĩ tôi dành quá nhiều thời gian cho các thiết bị điện tử.',
                'note_vi' => null,
            ],
            5 => [
                'english' => 'The microwave in my kitchen makes cooking faster and easier.',
                'vietnamese' => 'Lò vi sóng trong bếp của tôi làm cho nấu ăn nhanh hơn và dễ dàng hơn.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'Can you show me how to turn on this air conditioner?',
                'vietnamese' => 'Bạn có thể chỉ cho tôi cách bật máy điều hòa này không?',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Electronic devices help us stay connected with friends and family.',
                'vietnamese' => 'Các thiết bị điện tử giúp chúng ta kết nối với bạn bè và gia đình.',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I need to charge my phone because the battery is low.',
                'vietnamese' => 'Tôi cần sạc điện thoại vì pin yếu.',
                'note_vi' => 'Dùng \'charge\' cho sạc pin',
            ],
            9 => [
                'english' => 'Watching screens before bed is bad for your sleep.',
                'vietnamese' => 'Nhìn vào màn hình trước khi ngủ không tốt cho giấc ngủ của bạn.',
                'note_vi' => null,
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Asking for help with a device',
                'title_vi' => 'Xin trợ giúp về một thiết bị',
                'situation_vi' => 'Bạn muốn học cách sử dụng một chiếc máy ảnh kỹ thuật số mới. Bạn hỏi bạn thân của mình, người đã sử dụng nó trước đó.',
                'situation_en' => 'You want to learn how to use a new digital camera. You ask your close friend who has used it before.',
                'ai_role' => 'Your friend who knows how to use the camera',
                'student_role' => 'A student who wants to learn',
                'opening_line' => 'Hi! I see you have a new camera. Can you help me understand how to use it?',
            ],
            1 => [
                'title_en' => 'Discussing effects of devices on health',
                'title_vi' => 'Thảo luận về tác động của thiết bị đến sức khỏe',
                'situation_vi' => 'Bạn và một bạn cùng lớp đang nói chuyện về việc sử dụng điện thoại quá nhiều. Cả hai đều lo lắng về sức khỏe của mình.',
                'situation_en' => 'You and a classmate are talking about using phones too much. You are both worried about your health.',
                'ai_role' => 'Your classmate',
                'student_role' => 'A concerned student',
                'opening_line' => 'I think I\'m using my phone too much these days. What about you?',
            ],
        ],
    ],
    '9-12' => [
        'description_vi' => 'Học sinh luyện tập nói về các công việc, điểm mạnh của bản thân và kế hoạch tương lai.',
        'description_en' => 'Students practise talking about jobs, their strengths, and their future plans.',
        'patterns' => [
            0 => [
                'english' => 'I want to become a teacher because I like helping people.',
                'vietnamese' => 'Tôi muốn trở thành giáo viên vì tôi thích giúp đỡ mọi người.',
                'note_vi' => null,
            ],
            1 => [
                'english' => 'My strength is that I am good at mathematics.',
                'vietnamese' => 'Điểm mạnh của tôi là tôi giỏi toán.',
                'note_vi' => 'Dùng \'My strength is that...\' để nói về điểm mạnh',
            ],
            2 => [
                'english' => 'I think I will study engineering at university.',
                'vietnamese' => 'Tôi nghĩ tôi sẽ học kỹ thuật ở đại học.',
                'note_vi' => null,
            ],
            3 => [
                'english' => 'What job do you want to do in the future?',
                'vietnamese' => 'Bạn muốn làm công việc gì trong tương lai?',
                'note_vi' => null,
            ],
            4 => [
                'english' => 'I am interested in working as a doctor.',
                'vietnamese' => 'Tôi quan tâm đến việc làm bác sĩ.',
                'note_vi' => '\'Interested in\' + V-ing để nói về sở thích',
            ],
            5 => [
                'english' => 'My weakness is that I am not very confident when speaking English.',
                'vietnamese' => 'Điểm yếu của tôi là tôi không tự tin lắm khi nói tiếng Anh.',
                'note_vi' => null,
            ],
            6 => [
                'english' => 'I need to improve my English to achieve my dream.',
                'vietnamese' => 'Tôi cần cải thiện tiếng Anh của tôi để đạt được giấc mơ của tôi.',
                'note_vi' => null,
            ],
            7 => [
                'english' => 'Which subject do you think is most important for your career?',
                'vietnamese' => 'Bạn nghĩ môn học nào quan trọng nhất cho sự nghiệp của bạn?',
                'note_vi' => null,
            ],
            8 => [
                'english' => 'I am good at working with computers and technology.',
                'vietnamese' => 'Tôi giỏi làm việc với máy tính và công nghệ.',
                'note_vi' => null,
            ],
            9 => [
                'english' => 'In five years, I hope to be studying at a good university.',
                'vietnamese' => 'Trong năm năm tới, tôi hy vọng sẽ đang học ở một trường đại học tốt.',
                'note_vi' => 'Dùng \'In + thời gian\' để nói về tương lai',
            ],
        ],
        'scenarios' => [
            0 => [
                'title_en' => 'Career counselling at school',
                'title_vi' => 'Tư vấn nghề nghiệp ở trường',
                'situation_vi' => 'Bạn đang gặp cô giáo chủ nhiệm để thảo luận về kế hoạch nghề nghiệp của mình. Cô giáo muốn biết bạn muốn làm gì trong tương lai và điểm mạnh của bạn là gì.',
                'situation_en' => 'You are meeting your class teacher to talk about your career plans. The teacher wants to know what job you want and what your strengths are.',
                'ai_role' => 'Class teacher',
                'student_role' => 'Student',
                'opening_line' => 'Hello! I want to talk about your future plans. What job are you interested in?',
            ],
            1 => [
                'title_en' => 'Talking with a friend about career dreams',
                'title_vi' => 'Trò chuyện với bạn về giấc mơ nghề nghiệp',
                'situation_vi' => 'Bạn và một người bạn đang ngồi ở quán cà phê nói chuyện về những công việc mà các bạn muốn làm sau này. Bạn bè của bạn hỏi về kế hoạch của bạn và những điểm yếu mà bạn cần cải thiện.',
                'situation_en' => 'You and a friend are at a café talking about jobs you want to do later. Your friend asks about your plans and what you need to improve.',
                'ai_role' => 'Friend',
                'student_role' => 'Student',
                'opening_line' => 'Hey! I heard you want to study engineering. Tell me more about your dream job!',
            ],
        ],
    ],
];
