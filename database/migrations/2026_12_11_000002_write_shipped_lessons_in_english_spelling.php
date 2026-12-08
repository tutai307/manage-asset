<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The shipped lessons wrote Vietnamese names inside English text ("Hà Nội", "Tết", "bánh chưng"),
 * and three listening passages were written in Vietnamese. English text is English only, so these
 * become English spellings ("Hanoi", "Tet", "chung cake") and the passages are rewritten in English.
 *
 * Only a value still exactly as it was shipped is changed: anything a teacher edited is kept.
 * The seed files carry the same changes for new installations.
 */
return new class extends Migration
{
    /** table => column => list of [shipped text, English text] */
    private const COLUMNS = [
        'skill_exercises' => [
            'passage' => [
                0 => [
                    0 => 'Mẹ: Hôm nay chúng ta phải chuẩn bị cho Tết. Bạn nên dọn dẹp phòng của bạn.
An: Vâng, mẹ. Bạn nên trang trí nhà cái gì?
Mẹ: Chúng ta nên trang trí với hoa và đồ trang trí truyền thống. Đó là phong tục của chúng ta.
An: Tuyệt vời! Bạn phải thăm người thân không?
Mẹ: Đúng rồi. Chúng ta phải thăm người thân và tặng tiền lì xì cho trẻ em. Đó là truyền thống đặc biệt.
An: Tôi yêu Tết!',
                    1 => 'Mum: Today we must get ready for Tet. You should clean your room.
An: OK, Mum. What should we decorate the house with?
Mum: We should decorate it with flowers and traditional decorations. It\'s our custom.
An: Great! Must we visit our relatives?
Mum: Yes. We must visit our relatives and give lucky money to children. It\'s a special tradition.
An: I love Tet!',
                ],
                1 => [
                    0 => 'Linh: Bà ơi, bà có nhớ về thời thơ ấu của bà không?
Grandmother: Vâng, con. Tôi có rất nhiều ký ức đẹp. Hồi đó, tôi thường chơi với các bạn ở công viên mỗi ngày.
Linh: Bà thường chơi những trò chơi gì?
Grandmother: Tôi sẽ chơi nhảy dây và đá cầu. Những ký ức đó thật không thể quên được.
Linh: Ngày nay khác hơn nhiều. Bây giờ trẻ em thường chơi trò chơi điện tử.
Grandmother: Đúng vậy. Thế hệ của tôi và thế hệ của con rất khác nhau. Nhưng cả hai thế hệ đều có những truyền thống đẹp.',
                    1 => 'Linh: Grandma, do you remember your childhood?
Grandmother: Yes, dear. I have a lot of beautiful memories. Back then, I used to play with my friends in the park every day.
Linh: What games did you use to play?
Grandmother: We used to play jump rope and shuttlecock kicking. Those memories are unforgettable.
Linh: It\'s very different now. Nowadays, children often play video games.
Grandmother: That\'s right. My generation and your generation are very different. But both generations have beautiful traditions.',
                ],
                2 => [
                    0 => 'Linh: Bà ơi, lối sống xưa và nay có khác nhau không?
Grandmother: Có chứ, con yêu. In the past, we used to work in agriculture every day. Nowadays, many people work in the city with modern technology.
Linh: Compared to the past, is life better now?
Grandmother: Yes, we have more convenience. Whereas in the past we valued community and customs very much, nowadays young people focus on their own life.
Linh: So the values are different?
Grandmother: Yes, but family is still similar and important.',
                    1 => 'Linh: Grandma, is the way of life different now from the past?
Grandmother: Of course, my dear. In the past, we used to work in agriculture every day. Nowadays, many people work in the city with modern technology.
Linh: Compared to the past, is life better now?
Grandmother: Yes, we have more convenience. Whereas in the past we valued community and customs very much, nowadays young people focus on their own life.
Linh: So the values are different?
Grandmother: Yes, but family is still similar and important.',
                ],
                3 => [
                    0 => 'Linh has a small house in Hà Nội. Her house has five rooms: a bedroom, a living room, a kitchen, a bathroom, and a study room. In her bedroom, there is a bed next to the window. Under the bed, there are two boxes. In the living room, there is a sofa between two chairs. The table is next to the sofa. In the kitchen, there is a table on the wall. Linh likes her house very much.',
                    1 => 'Linh has a small house in Hanoi. Her house has five rooms: a bedroom, a living room, a kitchen, a bathroom, and a study room. In her bedroom, there is a bed next to the window. Under the bed, there are two boxes. In the living room, there is a sofa between two chairs. The table is next to the sofa. In the kitchen, there is a table on the wall. Linh likes her house very much.',
                ],
                4 => [
                    0 => 'Linh lives in a nice neighbourhood in Hà Nội. Her house is on Nguyễn Huệ Street, near a small bridge. The school is opposite her house, next to a park. The market is far from her house. To go to the market, Linh walks straight on Nguyễn Huệ Street. Then she turns left at the corner. The library is between the market and the school. Her friend Minh\'s house is next to the library. Linh\'s neighbourhood is very quiet and beautiful.',
                    1 => 'Linh lives in a nice neighbourhood in Hanoi. Her house is on Nguyen Hue Street, near a small bridge. The school is opposite her house, next to a park. The market is far from her house. To go to the market, Linh walks straight on Nguyen Hue Street. Then she turns left at the corner. The library is between the market and the school. Her friend Minh\'s house is next to the library. Linh\'s neighbourhood is very quiet and beautiful.',
                ],
                5 => [
                    0 => 'Minh is a Grade 6 student in Hà Nội. He usually watches television every evening. His favourite programmes are cartoons and comedies. He always turns on the television at 7 p.m. and watches for one hour. Minh sometimes watches documentaries because they are interesting and exciting. He never watches news because he thinks it is boring. His habit is to use the remote control to change channels. On weekends, Minh often watches drama programmes with his family. They usually turn off the television at 9 p.m.',
                    1 => 'Minh is a Grade 6 student in Hanoi. He usually watches television every evening. His favourite programmes are cartoons and comedies. He always turns on the television at 7 p.m. and watches for one hour. Minh sometimes watches documentaries because they are interesting and exciting. He never watches news because he thinks it is boring. His habit is to use the remote control to change channels. On weekends, Minh often watches drama programmes with his family. They usually turn off the television at 9 p.m.',
                ],
                6 => [
                    0 => 'Hoa is a student in Hà Nội. She likes many sports. Her favourite sport is swimming. She swims every day and she is very fit and healthy. Her friend Minh plays football. He is a good player and he plays for his school team. Minh and Hoa also like cycling and running. They exercise together three times a week. Minh\'s brother likes badminton and basketball. He plays badminton with his friends on weekends. All of them think sports are very good for their health.',
                    1 => 'Hoa is a student in Hanoi. She likes many sports. Her favourite sport is swimming. She swims every day and she is very fit and healthy. Her friend Minh plays football. He is a good player and he plays for his school team. Minh and Hoa also like cycling and running. They exercise together three times a week. Minh\'s brother likes badminton and basketball. He plays badminton with his friends on weekends. All of them think sports are very good for their health.',
                ],
                7 => [
                    0 => 'Hà Nội is the capital of Vietnam. It is a large and busy city with a population of about 8 million people. Hà Nội has many ancient landmarks like the Temple of Literature and the Old Quarter. Many tourists visit Hà Nội every year.

Dà Lạt is a smaller city in the mountains. It is more quiet than Hà Nội and more modern in some areas. Dà Lạt has beautiful buildings and natural attractions. The city is not as busy as Hà Nội, but it is very popular with tourists who love nature.',
                    1 => 'Hanoi is the capital of Vietnam. It is a large and busy city with a population of about 8 million people. Hanoi has many ancient landmarks like the Temple of Literature and the Old Quarter. Many tourists visit Hanoi every year.

Da Lat is a smaller city in the mountains. It is more quiet than Hanoi and more modern in some areas. Da Lat has beautiful buildings and natural attractions. The city is not as busy as Hanoi, but it is very popular with tourists who love nature.',
                ],
                8 => [
                    0 => 'Linh loves reading because it is very interesting. She reads books every day. Her reason for enjoying reading is that books help her learn new things.

Mai likes playing sports and swimming. She enjoys these activities because they are fun and relaxing. Mai plays badminton three times a week. Hùng loves listening to music and dancing. He enjoys dancing because it makes him happy. Hùng also likes cooking traditional Vietnamese food for his family.',
                    1 => 'Linh loves reading because it is very interesting. She reads books every day. Her reason for enjoying reading is that books help her learn new things.

Mai likes playing sports and swimming. She enjoys these activities because they are fun and relaxing. Mai plays badminton three times a week. Hung loves listening to music and dancing. He enjoys dancing because it makes him happy. Hung also likes cooking traditional Vietnamese food for his family.',
                ],
                9 => [
                    0 => 'Minh is a 12-year-old student in Hà Nội. He wants to have a healthy life. Every day, he ought to exercise for 30 minutes. He plays football with his friends after school. Minh should eat a good diet with lots of vegetables and fruit. He must avoid eating too much candy and fast food. He also sleeps eight hours every night because good sleep is important for his health.

Last week, Minh had a fever and a headache. He started to cough too. His mother took him to see a doctor. The doctor gave him medicine and said, "You must rest and drink warm water." Now Minh feels better. He knows that good habits help him avoid illness and disease.',
                    1 => 'Minh is a 12-year-old student in Hanoi. He wants to have a healthy life. Every day, he ought to exercise for 30 minutes. He plays football with his friends after school. Minh should eat a good diet with lots of vegetables and fruit. He must avoid eating too much candy and fast food. He also sleeps eight hours every night because good sleep is important for his health.

Last week, Minh had a fever and a headache. He started to cough too. His mother took him to see a doctor. The doctor gave him medicine and said, "You must rest and drink warm water." Now Minh feels better. He knows that good habits help him avoid illness and disease.',
                ],
                10 => [
                    0 => 'Linh and her friends are volunteers in Hà Nội. Every Saturday, they organize activities to help their neighborhood. They clean up the streets and parks in their community. They also care for elderly people in the local charity center. The volunteers donate food and clothes to families in need. Linh believes that volunteers make a difference in the environment and society. She thinks young people should participate in community service. Her friends ought to help the elderly more often. Through these activities, Linh and her team support their community and make it a better place.',
                    1 => 'Linh and her friends are volunteers in Hanoi. Every Saturday, they organize activities to help their neighborhood. They clean up the streets and parks in their community. They also care for elderly people in the local charity center. The volunteers donate food and clothes to families in need. Linh believes that volunteers make a difference in the environment and society. She thinks young people should participate in community service. Her friends ought to help the elderly more often. Through these activities, Linh and her team support their community and make it a better place.',
                ],
                11 => [
                    0 => 'Linh is a talented artist from Hà Nội. She enjoys playing the guitar and the piano. Her favorite instrument is the guitar because she loves playing modern songs. Linh\'s best friend Minh likes classical music. Minh enjoys playing the violin and performing at concerts. Last month, Linh and Minh went to a concert together. They watched a famous singer perform beautiful songs. Both girls enjoy listening to music and they want to be professional musicians in the future.',
                    1 => 'Linh is a talented artist from Hanoi. She enjoys playing the guitar and the piano. Her favorite instrument is the guitar because she loves playing modern songs. Linh\'s best friend Minh likes classical music. Minh enjoys playing the violin and performing at concerts. Last month, Linh and Minh went to a concert together. They watched a famous singer perform beautiful songs. Both girls enjoy listening to music and they want to be professional musicians in the future.',
                ],
                12 => [
                    0 => 'Minh: Hi Linh! Do you like music?
Linh: Yes, I do! I enjoy listening to modern songs. My favorite singer is Mỹ Tâm.
Minh: That\'s great! Do you play any instruments?
Linh: Yes, I play the guitar. I enjoy playing guitar very much.
Minh: Wow! Are you talented?
Linh: Thank you! I want to perform at a concert one day.
Minh: That\'s wonderful! I like classical music. I play the piano.
Linh: That\'s amazing! We both love music!',
                    1 => 'Minh: Hi Linh! Do you like music?
Linh: Yes, I do! I enjoy listening to modern songs. My favorite singer is My Tam.
Minh: That\'s great! Do you play any instruments?
Linh: Yes, I play the guitar. I enjoy playing guitar very much.
Minh: Wow! Are you talented?
Linh: Thank you! I want to perform at a concert one day.
Minh: That\'s wonderful! I like classical music. I play the piano.
Linh: That\'s amazing! We both love music!',
                ],
                13 => [
                    0 => 'Linh: Good morning! I would like to order a dish. What do you recommend?
Owner: Hello! Our cơm tấm is very delicious. The ingredients are fresh. We fry the fish and mix it with rice.
Linh: That sounds good. Is it spicy?
Owner: No, it is not spicy. It is a little salty and sweet.
Linh: Perfect! I would like one cơm tấm, please.
Owner: Great! We will prepare it for you now.',
                    1 => 'Linh: Good morning! I would like to order a dish. What do you recommend?
Owner: Hello! Our broken rice is very delicious. The ingredients are fresh. We fry the fish and mix it with rice.
Linh: That sounds good. Is it spicy?
Owner: No, it is not spicy. It is a little salty and sweet.
Linh: Perfect! I would like one broken rice, please.
Owner: Great! We will prepare it for you now.',
                ],
                14 => [
                    0 => 'Last week, Minh visited Thang Long School in Hà Nội. The school is very modern and beautiful. The classrooms are as bright as the library. The playground is more spacious than the old playground at Minh\'s school. The laboratory is very different from traditional schools. Students wear blue and white uniforms. They study many subjects like Maths, English, and Science. The buildings are similar to other modern schools in the city. Minh thinks Thang Long School is more interesting than his own school.',
                    1 => 'Last week, Minh visited Thang Long School in Hanoi. The school is very modern and beautiful. The classrooms are as bright as the library. The playground is more spacious than the old playground at Minh\'s school. The laboratory is very different from traditional schools. Students wear blue and white uniforms. They study many subjects like Maths, English, and Science. The buildings are similar to other modern schools in the city. Minh thinks Thang Long School is more interesting than his own school.',
                ],
                15 => [
                    0 => 'Tet is the most important festival in Vietnam. It is celebrated in January or February every year. During Tet, colorful decorations are put up in homes and streets. Lanterns are hung everywhere, and parades are organized in many cities. Families gather together to enjoy special food like bánh chưng and mứt. Traditional music and dance are performed at the festival. Fireworks are lit to welcome the new year. Many people participate in the celebrations by wearing beautiful costumes. Tet is an exciting time when Vietnamese traditions are shared and enjoyed by everyone.',
                    1 => 'Tet is the most important festival in Vietnam. It is celebrated in January or February every year. During Tet, colorful decorations are put up in homes and streets. Lanterns are hung everywhere, and parades are organized in many cities. Families gather together to enjoy special food like chung cake and candied fruit. Traditional music and dance are performed at the festival. Fireworks are lit to welcome the new year. Many people participate in the celebrations by wearing beautiful costumes. Tet is an exciting time when Vietnamese traditions are shared and enjoyed by everyone.',
                ],
                16 => [
                    0 => 'Linh: Hi Minh! Do you celebrate Tết Festival in your family?
Minh: Yes, we do! Tết is celebrated in January or February. It is a very important tradition.
Linh: That sounds exciting! What happens at Tết?
Minh: Many things! The streets are decorated with colorful lanterns and flowers. A big parade takes place in the city center. People wear beautiful costumes and dance to traditional music.
Linh: Do you participate in the parade?
Minh: Sometimes! But I enjoy watching the fireworks with my family. We also gather together and eat special food.
Linh: That\'s wonderful!',
                    1 => 'Linh: Hi Minh! Do you celebrate Tet Festival in your family?
Minh: Yes, we do! Tet is celebrated in January or February. It is a very important tradition.
Linh: That sounds exciting! What happens at Tet?
Minh: Many things! The streets are decorated with colorful lanterns and flowers. A big parade takes place in the city center. People wear beautiful costumes and dance to traditional music.
Linh: Do you participate in the parade?
Minh: Sometimes! But I enjoy watching the fireworks with my family. We also gather together and eat special food.
Linh: That\'s wonderful!',
                ],
                17 => [
                    0 => 'Minh is a student in Hà Nội. In his free time, he enjoys playing sports very much. He loves playing football with his friends after school. He also likes watching films on weekends. Minh\'s favourite hobby is reading. He enjoys reading adventure stories and comic books. However, he hates doing homework! On Sundays, Minh prefers listening to music and drawing. He is interested in cooking too, and he enjoys making bánh mì and phở with his mother.',
                    1 => 'Minh is a student in Hanoi. In his free time, he enjoys playing sports very much. He loves playing football with his friends after school. He also likes watching films on weekends. Minh\'s favourite hobby is reading. He enjoys reading adventure stories and comic books. However, he hates doing homework! On Sundays, Minh prefers listening to music and drawing. He is interested in cooking too, and he enjoys making banh mi and pho with his mother.',
                ],
                18 => [
                    0 => 'Hạnh lives in a small village in the countryside near Hà Nội. Her lifestyle is very different from city life. The countryside is more peaceful and has fresher air compared to the city. There is less pollution here. Hạnh\'s family has a farm where they grow rice and vegetables. Every year, they harvest their crops in autumn. Life in the countryside is simpler than in the city, but the community is very strong. People help each other. However, the countryside has fewer facilities and is less convenient than the city. There are not many shops or schools nearby. Despite these challenges, Hạnh loves her peaceful life and fresh air.',
                    1 => 'Hanh lives in a small village in the countryside near Hanoi. Her lifestyle is very different from city life. The countryside is more peaceful and has fresher air compared to the city. There is less pollution here. Hanh\'s family has a farm where they grow rice and vegetables. Every year, they harvest their crops in autumn. Life in the countryside is simpler than in the city, but the community is very strong. People help each other. However, the countryside has fewer facilities and is less convenient than the city. There are not many shops or schools nearby. Despite these challenges, Hanh loves her peaceful life and fresh air.',
                ],
                19 => [
                    0 => 'Linh: Hi Minh! Do you know about the Tày ethnic group?
Minh: Yes! The Tày people live in northern Việt Nam. Their costumes are made from colorful fabric.
Linh: That\'s right. The embroidery on their clothes is very beautiful and unique.
Minh: I agree. Their traditions are celebrated by the whole community during festivals.
Linh: Their handicrafts are very distinctive. Baskets and cloth are woven by skilled workers.
Minh: Yes, and their heritage is preserved by young people today.',
                    1 => 'Linh: Hi Minh! Do you know about the Tay ethnic group?
Minh: Yes! The Tay people live in northern Viet Nam. Their costumes are made from colorful fabric.
Linh: That\'s right. The embroidery on their clothes is very beautiful and unique.
Minh: I agree. Their traditions are celebrated by the whole community during festivals.
Linh: Their handicrafts are very distinctive. Baskets and cloth are woven by skilled workers.
Minh: Yes, and their heritage is preserved by young people today.',
                ],
                20 => [
                    0 => 'Tet is the most important festival in Vietnam. It is a lunar celebration when families gather together for reunion. During Tet, people should clean their homes and decorate with flowers. Children must respect their parents and grandparents by greeting them politely. Families ought to worship their ancestors and visit the pagoda. Many people prepare special food like bánh chưng and give lucky money to children. These customs and traditions must be passed down to the next generation. Tet helps Vietnamese people remember their culture and family values.',
                    1 => 'Tet is the most important festival in Vietnam. It is a lunar celebration when families gather together for reunion. During Tet, people should clean their homes and decorate with flowers. Children must respect their parents and grandparents by greeting them politely. Families ought to worship their ancestors and visit the pagoda. Many people prepare special food like chung cake and give lucky money to children. These customs and traditions must be passed down to the next generation. Tet helps Vietnamese people remember their culture and family values.',
                ],
                21 => [
                    0 => 'Linh: Hi Minh! Do you like living in Hà Nội?
Minh: Yes, but it\'s more crowded and noisier than my village. The traffic is terrible.
Linh: I agree. But the city has better education and more job opportunities.
Minh: That\'s true. However, living in the city is more expensive. And there is more pollution.
Linh: Yes, but the city has more entertainment and modern facilities. The disadvantage is the stress.
Minh: Exactly! The country is less crowded and more peaceful. It\'s the best place for me.',
                    1 => 'Linh: Hi Minh! Do you like living in Hanoi?
Minh: Yes, but it\'s more crowded and noisier than my village. The traffic is terrible.
Linh: I agree. But the city has better education and more job opportunities.
Minh: That\'s true. However, living in the city is more expensive. And there is more pollution.
Linh: Yes, but the city has more entertainment and modern facilities. The disadvantage is the stress.
Minh: Exactly! The country is less crowded and more peaceful. It\'s the best place for me.',
                ],
                22 => [
                    0 => 'My grandmother often tells me about her childhood in Hà Nội. Back then, she used to walk to school every day, and she would play with her friends in the park after classes. Those were unforgettable memories for her. She says that life was different from nowadays. Her generation did not have computers or smartphones. They would spend time together more than young people do today. Nowadays, I compare my life with hers, and I see many changes. However, some traditions are similar. We still celebrate Tết together as a family, just like she did. My grandmother feels nostalgic when she remembers those old days.',
                    1 => 'My grandmother often tells me about her childhood in Hanoi. Back then, she used to walk to school every day, and she would play with her friends in the park after classes. Those were unforgettable memories for her. She says that life was different from nowadays. Her generation did not have computers or smartphones. They would spend time together more than young people do today. Nowadays, I compare my life with hers, and I see many changes. However, some traditions are similar. We still celebrate Tet together as a family, just like she did. My grandmother feels nostalgic when she remembers those old days.',
                ],
                23 => [
                    0 => 'Last summer, Linh had an unforgettable adventure in Hạ Long Bay. Before she went there, she had never seen such a beautiful place. During her journey, she encountered many challenges. The boat had broken down before they reached the island, but Linh overcame her fear and helped the captain. Her achievement made a strong impression on everyone. The trip turned out to be thrilling and memorable. Now when Linh looks back on that experience, she does not regret anything. She reflects on how brave she was, and she feels proud of herself.',
                    1 => 'Last summer, Linh had an unforgettable adventure in Ha Long Bay. Before she went there, she had never seen such a beautiful place. During her journey, she encountered many challenges. The boat had broken down before they reached the island, but Linh overcame her fear and helped the captain. Her achievement made a strong impression on everyone. The trip turned out to be thrilling and memorable. Now when Linh looks back on that experience, she does not regret anything. She reflects on how brave she was, and she feels proud of herself.',
                ],
            ],
            'instructions_en' => [
                0 => [
                    0 => 'Write 5-8 sentences comparing two Vietnamese cities. Use comparative and superlative adjectives to describe their features. You can choose any two cities you know (for example: Hà Nội and Thành phố Hồ Chí Minh, or Đà Nẵng and Huế).',
                    1 => 'Write 5-8 sentences comparing two Vietnamese cities. Use comparative and superlative adjectives to describe their features. You can choose any two cities you know (for example: Hanoi and Ho Chi Minh City, or Da Nang and Hue).',
                ],
                1 => [
                    0 => 'Listen to the conversation about Tết Festival. Then answer the questions below.',
                    1 => 'Listen to the conversation about Tet Festival. Then answer the questions below.',
                ],
                2 => [
                    0 => 'Write a short paragraph (50-80 words) about a festival celebrated in Vietnam. Use the present simple passive voice to describe what happens at the festival. You can choose Tết, Mid-Autumn Festival, or another Vietnamese festival you know.',
                    1 => 'Write a short paragraph (50-80 words) about a festival celebrated in Vietnam. Use the present simple passive voice to describe what happens at the festival. You can choose Tet, Mid-Autumn Festival, or another Vietnamese festival you know.',
                ],
                3 => [
                    0 => 'Listen to the conversation about the Tày ethnic group. Answer the questions below.',
                    1 => 'Listen to the conversation about the Tay ethnic group. Answer the questions below.',
                ],
                4 => [
                    0 => 'Write a short paragraph (50-80 words) about an ethnic group in Viet Nam. Use the present simple passive voice to describe how their costumes, handicrafts, or festivals are made or celebrated. You can write about the Tày, Thái, Muong, Hmong, or any ethnic group you know.',
                    1 => 'Write a short paragraph (50-80 words) about an ethnic group in Viet Nam. Use the present simple passive voice to describe how their costumes, handicrafts, or festivals are made or celebrated. You can write about the Tay, Thai, Muong, Hmong, or any ethnic group you know.',
                ],
            ],
            'prompt_en' => [
                0 => [
                    0 => 'Imagine a robot that helps people at home in Hà Nội. Write about:
- What the robot can do (use at least 2 abilities with \'can\')
- What the robot cannot do (use at least 1 ability with \'cannot\')
- Why this robot is useful or dangerous',
                    1 => 'Imagine a robot that helps people at home in Hanoi. Write about:
- What the robot can do (use at least 2 abilities with \'can\')
- What the robot cannot do (use at least 1 ability with \'cannot\')
- Why this robot is useful or dangerous',
                ],
                1 => [
                    0 => 'Imagine you are shopping for a new shirt at a clothing shop in Hà Nội. Write a dialogue where you:
- Ask about the price and size of a shirt
- Ask to try it on
- Ask about the color or material
- Ask about a discount or decide to pay',
                    1 => 'Imagine you are shopping for a new shirt at a clothing shop in Hanoi. Write a dialogue where you:
- Ask about the price and size of a shirt
- Ask to try it on
- Ask about the color or material
- Ask about a discount or decide to pay',
                ],
            ],
            'title_en' => [
                0 => [
                    0 => 'At Quán Cơm Tấm',
                    1 => 'At the Broken Rice Restaurant',
                ],
                1 => [
                    0 => 'Tết Festival in Vietnam',
                    1 => 'Tet Festival in Vietnam',
                ],
                2 => [
                    0 => 'The Tày Ethnic Group',
                    1 => 'The Tay Ethnic Group',
                ],
            ],
        ],
        'exercise_questions' => [
            'explanation_vi' => [
                0 => [
                    0 => 'Mẹ nói \'Bạn nên dọn dẹp phòng của bạn\' - An nên dọn dẹp phòng.',
                    1 => 'Mẹ nói \'You should clean your room.\' - An nên dọn phòng của mình.',
                ],
                1 => [
                    0 => 'Mẹ nói \'Chúng ta nên trang trí với hoa và đồ trang trí truyền thống\'.',
                    1 => 'Mẹ nói \'We should decorate it with flowers and traditional decorations.\'',
                ],
                2 => [
                    0 => 'Mẹ nói \'Đó là truyền thống đặc biệt\' - đó là lý do tại sao họ phải thăm người thân.',
                    1 => 'Mẹ nói \'It\'s a special tradition.\' - đó là lý do họ phải đi thăm người thân.',
                ],
                3 => [
                    0 => 'Mẹ nói \'Chúng ta phải thăm người thân và tặng tiền lì xì cho trẻ em\' - tiền lì xì là đáp án.',
                    1 => 'Mẹ nói \'We must visit our relatives and give lucky money to children.\' - lucky money (tiền lì xì) là đáp án.',
                ],
                4 => [
                    0 => 'Bà ngoại nói: \'Hồi đó, tôi thường chơi với các bạn ở công viên mỗi ngày\' và \'Tôi sẽ chơi nhảy dây và đá cầu.\'',
                    1 => 'Bà nói: \'Back then, I used to play with my friends in the park every day.\' và \'We used to play jump rope and shuttlecock kicking.\'',
                ],
                5 => [
                    0 => 'Linh nói: \'Ngày nay khác hơn nhiều. Bây giờ trẻ em thường chơi trò chơi điện tử.\'',
                    1 => 'Linh nói: \'Nowadays, children often play video games.\' và bà đồng ý: \'That\'s right.\'',
                ],
                6 => [
                    0 => 'Bà ngoại nói: \'Tôi có rất nhiều ký ức đẹp\' và \'Những ký ức đó thật không thể quên được.\'',
                    1 => 'Bà nói: \'I have a lot of beautiful memories.\' và \'Those memories are unforgettable.\'',
                ],
                7 => [
                    0 => 'Bà ngoại nói: \'Thế hệ của tôi và thế hệ của con rất khác nhau.\' (different = khác nhau)',
                    1 => 'Bà nói: \'My generation and your generation are very different.\' (different = khác nhau)',
                ],
                8 => [
                    0 => 'Đoạn văn nói \'Her house is on Nguyễn Huệ Street, near a small bridge.\'',
                    1 => 'Đoạn văn nói \'Her house is on Nguyen Hue Street, near a small bridge.\'',
                ],
                9 => [
                    0 => 'Đoạn văn nói \'Linh walks straight on Nguyễn Huệ Street. Then she turns left at the corner.\'',
                    1 => 'Đoạn văn nói \'Linh walks straight on Nguyen Hue Street. Then she turns left at the corner.\'',
                ],
                10 => [
                    0 => 'Đoạn văn nói rõ \'Hà Nội is the capital of Vietnam\'.',
                    1 => 'Đoạn văn nói rõ \'Hanoi is the capital of Vietnam\'.',
                ],
                11 => [
                    0 => 'Đoạn văn nói \'Dà Lạt has beautiful buildings and natural attractions\'.',
                    1 => 'Đoạn văn nói \'Da Lat has beautiful buildings and natural attractions\'.',
                ],
                12 => [
                    0 => 'Câu so sánh \'as...as\' được dùng: \'The city is not as busy as Hà Nội\'.',
                    1 => 'Câu so sánh \'as...as\' được dùng: \'The city is not as busy as Hanoi\'.',
                ],
                13 => [
                    0 => 'Đoạn văn nói \'Hùng loves listening to music and dancing.\'',
                    1 => 'Đoạn văn nói \'Hung loves listening to music and dancing.\'',
                ],
                14 => [
                    0 => 'Từ \'food\' hoàn thành câu từ đoạn văn: \'Hùng also likes cooking traditional Vietnamese food for his family.\'',
                    1 => 'Từ \'food\' hoàn thành câu từ đoạn văn: \'Hung also likes cooking traditional Vietnamese food for his family.\'',
                ],
                15 => [
                    0 => 'Minh nói: \'Tết is celebrated in January or February\' (Tết được tổ chức vào tháng Một hoặc tháng Hai).',
                    1 => 'Minh nói: \'Tet is celebrated in January or February\' (Tết được tổ chức vào tháng Một hoặc tháng Hai).',
                ],
                16 => [
                    0 => 'Đoạn văn nói \'he enjoys making bánh mì and phở with his mother.\'',
                    1 => 'Đoạn văn nói \'he enjoys making banh mi and pho with his mother.\'',
                ],
                17 => [
                    0 => 'Đoạn văn nói rõ \'Hạnh lives in a small village in the countryside near Hà Nội\'.',
                    1 => 'Đoạn văn nói rõ \'Hanh lives in a small village in the countryside near Hanoi\'.',
                ],
                18 => [
                    0 => 'Minh nói \'The Tày people live in northern Việt Nam\' - dân tộc Tày sống ở miền bắc Việt Nam.',
                    1 => 'Minh nói \'The Tay people live in northern Viet Nam\' - dân tộc Tày sống ở miền bắc Việt Nam.',
                ],
                19 => [
                    0 => 'Bài văn nói \'We still celebrate Tết together as a family, just like she did\' (chúng tôi vẫn tổ chức Tết cùng gia đình, giống như bà đã làm).',
                    1 => 'Bài văn nói \'We still celebrate Tet together as a family, just like she did\' (chúng tôi vẫn tổ chức Tết cùng gia đình, giống như bà đã làm).',
                ],
                20 => [
                    0 => 'Đoạn văn nói rõ \'Linh had an unforgettable adventure in Hạ Long Bay\'.',
                    1 => 'Đoạn văn nói rõ \'Linh had an unforgettable adventure in Ha Long Bay\'.',
                ],
            ],
            'answer' => [
                0 => [
                    0 => 'On Nguyễn Huệ Street, near a small bridge',
                    1 => 'On Nguyen Hue Street, near a small bridge',
                ],
                1 => [
                    0 => 'Dà Lạt is smaller and more quiet',
                    1 => 'Da Lat is smaller and more quiet',
                ],
                2 => [
                    0 => 'Cơm tấm',
                    1 => 'Broken rice',
                ],
                3 => [
                    0 => 'In a small village in the countryside near Hà Nội',
                    1 => 'In a small village in the countryside near Hanoi',
                ],
                4 => [
                    0 => 'In northern Việt Nam',
                    1 => 'In northern Viet Nam',
                ],
                5 => [
                    0 => 'Celebrating Tết together as a family',
                    1 => 'Celebrating Tet together as a family',
                ],
                6 => [
                    0 => 'Hạ Long Bay',
                    1 => 'Ha Long Bay',
                ],
            ],
            'prompt' => [
                0 => [
                    0 => 'What is Hà Nội?',
                    1 => 'What is Hanoi?',
                ],
                1 => [
                    0 => 'How is Dà Lạt different from Hà Nội?',
                    1 => 'How is Da Lat different from Hanoi?',
                ],
                2 => [
                    0 => 'What attracts tourists to Dà Lạt?',
                    1 => 'What attracts tourists to Da Lat?',
                ],
                3 => [
                    0 => 'Hà Nội has a larger population than Dà Lạt.',
                    1 => 'Hanoi has a larger population than Da Lat.',
                ],
                4 => [
                    0 => 'Dà Lạt is not ___ busy as Hà Nội.',
                    1 => 'Da Lat is not ___ busy as Hanoi.',
                ],
                5 => [
                    0 => 'Hùng enjoys listening to music and dancing.',
                    1 => 'Hung enjoys listening to music and dancing.',
                ],
                6 => [
                    0 => 'Hùng likes cooking traditional Vietnamese ___ for his family.',
                    1 => 'Hung likes cooking traditional Vietnamese ___ for his family.',
                ],
                7 => [
                    0 => 'Is the cơm tấm spicy?',
                    1 => 'Is the broken rice spicy?',
                ],
                8 => [
                    0 => 'Linh would like one cơm tấm. The ingredients are ___.',
                    1 => 'Linh would like one broken rice. The ingredients are ___.',
                ],
                9 => [
                    0 => 'When is Tết Festival celebrated?',
                    1 => 'When is Tet Festival celebrated?',
                ],
                10 => [
                    0 => 'What does Minh enjoy watching at Tết?',
                    1 => 'What does Minh enjoy watching at Tet?',
                ],
                11 => [
                    0 => 'Minh enjoys making bánh mì and phở with his ___.',
                    1 => 'Minh enjoys making banh mi and pho with his ___.',
                ],
                12 => [
                    0 => 'Where does Hạnh live?',
                    1 => 'Where does Hanh live?',
                ],
                13 => [
                    0 => 'What does Hạnh\'s family grow on their farm?',
                    1 => 'What does Hanh\'s family grow on their farm?',
                ],
                14 => [
                    0 => 'Hạnh\'s family harvests their crops in ___.',
                    1 => 'Hanh\'s family harvests their crops in ___.',
                ],
                15 => [
                    0 => 'Where do the Tày people live?',
                    1 => 'Where do the Tay people live?',
                ],
                16 => [
                    0 => 'What are Tày costumes made from?',
                    1 => 'What are Tay costumes made from?',
                ],
                17 => [
                    0 => 'Who preserves the Tày heritage?',
                    1 => 'Who preserves the Tay heritage?',
                ],
                18 => [
                    0 => 'Linh had seen Hạ Long Bay many times before her journey last summer.',
                    1 => 'Linh had seen Ha Long Bay many times before her journey last summer.',
                ],
            ],
        ],
        'sentence_patterns' => [
            'english' => [
                0 => [
                    0 => 'My favourite artist is Sơn Tùng M-TP. He sings very well.',
                    1 => 'My favourite artist is Son Tung M-TP. He sings very well.',
                ],
                1 => [
                    0 => 'In the future, you will travel from Hà Nội to Sài Gòn in one hour.',
                    1 => 'In the future, you will travel from Hanoi to Saigon in one hour.',
                ],
                2 => [
                    0 => 'I remember my grandmother making bánh chưng for Tết.',
                    1 => 'I remember my grandmother making chung cake for Tet.',
                ],
                3 => [
                    0 => 'Five years ago, my family moved to Hà Nội from the countryside.',
                    1 => 'Five years ago, my family moved to Hanoi from the countryside.',
                ],
            ],
        ],
    ];

    /** A shipped answer option => its English text. */
    private const OPTIONS = [
        'On Nguyễn Huệ Street, near a small bridge' => 'On Nguyen Hue Street, near a small bridge',
        'Dà Lạt is larger and busier' => 'Da Lat is larger and busier',
        'Dà Lạt is smaller and more quiet' => 'Da Lat is smaller and more quiet',
        'Dà Lạt has more tourists' => 'Da Lat has more tourists',
        'Dà Lạt is the capital of Vietnam' => 'Da Lat is the capital of Vietnam',
        'Bún chả' => 'Bun cha',
        'Cơm tấm' => 'Broken rice',
        'Phở' => 'Pho',
        'In a small village in the countryside near Hà Nội' => 'In a small village in the countryside near Hanoi',
        'In a big city in the center of Hà Nội' => 'In a big city in the center of Hanoi',
        'In southern Việt Nam' => 'In southern Viet Nam',
        'In northern Việt Nam' => 'In northern Viet Nam',
        'In central Việt Nam' => 'In central Viet Nam',
        'Celebrating Tết together as a family' => 'Celebrating Tet together as a family',
        'Hạ Long Bay' => 'Ha Long Bay',
        'Phú Quốc Island' => 'Phu Quoc Island',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            foreach (self::COLUMNS as $table => $columns) {
                foreach ($columns as $column => $pairs) {
                    foreach ($pairs as [$shipped, $english]) {
                        DB::table($table)->where($column, $shipped)->update([$column => $english]);
                    }
                }
            }

            DB::table('exercise_questions')->whereNotNull('options')->orderBy('id')->each(function ($question) {
                $options = json_decode($question->options, true);

                if (! is_array($options)) {
                    return;
                }

                $english = array_map(fn ($option) => is_string($option) ? (self::OPTIONS[$option] ?? $option) : $option, $options);

                if ($english !== $options) {
                    DB::table('exercise_questions')->where('id', $question->id)->update(['options' => json_encode($english)]);
                }
            });
        });
    }

    /**
     * Forward-only: the Vietnamese spellings are not put back.
     */
    public function down(): void {}
};
