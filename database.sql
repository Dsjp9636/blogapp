-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql209.infinityfree.com
-- Generation Time: Nov 08, 2025 at 09:52 PM
-- Server version: 11.4.7-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_40321464_blog_app`
--

-- --------------------------------------------------------

--
-- Table structure for table `blogPost`
--

CREATE TABLE `blogPost` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blogPost`
--

INSERT INTO `blogPost` (`id`, `user_id`, `title`, `content`, `image`, `created_at`, `updated_at`) VALUES
(1, 11, 'Getting Started with Web Development in 2025', '# Welcome to Web Development!\r\n\r\nWeb development has evolved tremendously over the years. In 2025, the landscape is more exciting than ever.\r\n\r\n## What You Need to Know\r\n\r\nModern web development requires understanding of:\r\n\r\n- **HTML5**: The structure of web pages\r\n- **CSS3**: Styling and animations\r\n- **JavaScript**: Adding interactivity\r\n- **Backend Languages**: PHP, Python, Node.js\r\n- **Databases**: MySQL, PostgreSQL, MongoDB\r\n\r\n## Why Learn Web Development?\r\n\r\nThe demand for web developers continues to grow. Companies need:\r\n\r\n1. Responsive websites\r\n2. Web applications\r\n3. E-commerce platforms\r\n4. Content management systems\r\n\r\n## Getting Started\r\n\r\nStart with the basics. Learn HTML and CSS first, then move to JavaScript. Don\'\'t rush - take your time to understand each concept.\r\n\r\n> \"The best way to learn is by building projects!\"\r\n\r\n## Resources\r\n\r\n- FreeCodeCamp\r\n- MDN Web Docs\r\n- W3Schools\r\n- YouTube tutorials\r\n\r\nHappy coding! ðŸš€\',\r\nDATE_SUB(NOW(), INTERVAL 5 DAY));\r\n\r\n-- Blog Post 2: Lifestyle\r\nINSERT INTO blogPost (user_id, title, content, created_at) VALUES \r\n(1, \'10 Productivity Tips for Remote Workers\',\r\n\'# Boost Your Productivity While Working From Home\r\n\r\nWorking remotely has become the new normal. Here are my top tips for staying productive.\r\n\r\n## 1. Create a Dedicated Workspace\r\n\r\nHaving a specific area for work helps separate professional and personal life. Even a small corner works!\r\n\r\n## 2. Stick to a Schedule\r\n\r\n- Wake up at the same time\r\n- Start work at consistent hours\r\n- Take regular breaks\r\n- End work at a set time\r\n\r\n## 3. Use the Pomodoro Technique\r\n\r\nWork for 25 minutes, then take a 5-minute break. After 4 cycles, take a longer 15-30 minute break.\r\n\r\n## 4. Minimize Distractions\r\n\r\nTurn off social media notifications during work hours. Use apps like:\r\n\r\n- Focus@Will\r\n- Forest App\r\n- Freedom\r\n\r\n## 5. Stay Connected\r\n\r\nRegular video calls with colleagues help maintain team spirit and reduce isolation.\r\n\r\n## 6. Exercise Regularly\r\n\r\nPhysical activity boosts mental clarity. Try:\r\n- Morning walks\r\n- Yoga sessions\r\n- Home workouts\r\n\r\n## 7. Eat Healthy\r\n\r\nDon\'\'t skip meals. Keep healthy snacks nearby:\r\n- Fruits\r\n- Nuts\r\n- Yogurt\r\n\r\n## 8. Take Real Breaks\r\n\r\nStep away from your screen. Go outside, read a book, or just relax.\r\n\r\n## 9. Set Boundaries\r\n\r\nCommunicate your work hours to family and friends. Learn to say no to non-urgent requests.\r\n\r\n## 10. Review Your Day\r\n\r\nEnd each day by reviewing what you accomplished. Celebrate small wins!', '690cd4e0c7e5f_1762448608.png', '2025-11-06 17:03:28', '2025-11-06 17:03:28'),
(2, 12, '10 Productivity Tips for Remote Workers', '# Boost Your Productivity While Working From Home\r\n\r\nWorking remotely has become the new normal. Here are my top tips for staying productive.\r\n\r\n## 1. Create a Dedicated Workspace\r\n\r\nHaving a specific area for work helps separate professional and personal life. Even a small corner works!\r\n\r\n## 2. Stick to a Schedule\r\n\r\n- Wake up at the same time\r\n- Start work at consistent hours\r\n- Take regular breaks\r\n- End work at a set time\r\n\r\n## 3. Use the Pomodoro Technique\r\n\r\nWork for 25 minutes, then take a 5-minute break. After 4 cycles, take a longer 15-30 minute break.\r\n\r\n## 4. Minimize Distractions\r\n\r\nTurn off social media notifications during work hours. Use apps like:\r\n\r\n- Focus@Will\r\n- Forest App\r\n- Freedom\r\n\r\n## 5. Stay Connected\r\n\r\nRegular video calls with colleagues help maintain team spirit and reduce isolation.\r\n\r\n## 6. Exercise Regularly\r\n\r\nPhysical activity boosts mental clarity. Try:\r\n- Morning walks\r\n- Yoga sessions\r\n- Home workouts\r\n\r\n## 7. Eat Healthy\r\n\r\nDon\'\'t skip meals. Keep healthy snacks nearby:\r\n- Fruits\r\n- Nuts\r\n- Yogurt\r\n\r\n## 8. Take Real Breaks\r\n\r\nStep away from your screen. Go outside, read a book, or just relax.\r\n\r\n## 9. Set Boundaries\r\n\r\nCommunicate your work hours to family and friends. Learn to say no to non-urgent requests.\r\n\r\n## 10. Review Your Day\r\n\r\nEnd each day by reviewing what you accomplished. Celebrate small wins!\r\n\r\n---\r\n\r\n*What are your favorite productivity tips? Share in the comments!*', '690d57d66c979_1762482134.png', '2025-11-07 02:22:14', '2025-11-07 02:22:14'),
(5, 14, 'Hidden Gems: 5 Underrated Travel Destinations', '# Discover the Road Less Traveled\r\nTired of crowded tourist spots? Here are 5 amazing destinations that deserve more attention.\r\n\r\n## 1. 🏔️ Ella, Sri Lanka\r\n\r\nNestled in the mountains, Ella offers:\r\n- Stunning tea plantations\r\n- Nine Arch Bridge\r\n- Little Adam\'\'s Peak hike\r\n- Ravana Falls\r\n\r\n**Best time to visit:** January to March\r\n\r\n## 2. 🏖️ Hoi An, Vietnam\r\n\r\nThis ancient town is magical:\r\n- Lantern-lit streets\r\n- Tailor shops everywhere\r\n- Delicious street food\r\n- Beach nearby\r\n\r\n**Must try:** Cao Lau noodles\r\n\r\n## 3. 🌄 Gimmelwald, Switzerland\r\n\r\nA car-free village in the Swiss Alps:\r\n- Breathtaking mountain views\r\n- Hiking trails galore\r\n- Traditional Swiss culture\r\n- Peace and quiet\r\n\r\n**Pro tip:** Stay in a mountain hut\r\n\r\n## 4. 🏛️ Kotor, Montenegro\r\n\r\nMedieval charm meets stunning nature:\r\n- Walled Old Town\r\n- Bay of Kotor views\r\n- Castle fortress hike\r\n- Affordable prices\r\n\r\n**Don\'\'t miss:** Sunset from the fortress\r\n\r\n## 5. 🌊 Faroe Islands\r\n\r\nDramatic landscapes await:\r\n- Towering cliffs\r\n- Colorful villages\r\n- Puffin colonies\r\n- Waterfalls everywhere\r\n\r\n**Best for:** Photography enthusiasts\r\n\r\n---\r\n\r\n## Planning Your Trip\r\n\r\nRemember to:\r\n- Research visa requirements\r\n- Book accommodations early\r\n- Learn basic local phrases\r\n- Respect local culture\r\n- Travel sustainably\r\n\r\n*Have you visited any hidden gems? Share your discoveries!*', '690f85adca075_1762624941.png', '2025-11-08 18:02:21', '2025-11-08 18:02:21'),
(6, 15, 'Easy Meal Prep Ideas for Busy Weekdays', '# Save Time and Eat Healthy with Meal Prep\r\n\r\nMeal prepping has changed my life! Here\'\'s how you can do it too.\r\n\r\n## Why Meal Prep?\r\n\r\nBenefits include:\r\n- Saves time during the week\r\n- Reduces food waste\r\n- Saves money\r\n- Healthier eating habits\r\n- Less stress about meals\r\n\r\n## Getting Started\r\n\r\n### Equipment Needed:\r\n- Glass meal prep containers\r\n- Sharp knives\r\n- Cutting board\r\n- Storage bags\r\n\r\n### Sunday Prep Session (2-3 hours)\r\n\r\n## Easy Meal Prep Ideas\r\n\r\n### Breakfast Options:\r\n\r\n**Overnight Oats**\r\n```\r\n- Oats + milk + chia seeds\r\n- Top with fruits and honey\r\n- Refrigerate overnight\r\n- Grab and go!\r\n```\r\n\r\n**Egg Muffins**\r\n- Beat eggs with vegetables\r\n- Pour into muffin tins\r\n- Bake at 350°F for 20 minutes\r\n- Store in fridge\r\n\r\n### Lunch Ideas:\r\n\r\n**Buddha Bowls**\r\n1. Choose a grain (rice, quinoa)\r\n2. Add protein (chicken, tofu)\r\n3. Load with vegetables\r\n4. Add dressing\r\n\r\n**Mason Jar Salads**\r\nLayer from bottom to top:\r\n- Dressing\r\n- Hard vegetables\r\n- Protein\r\n- Soft vegetables\r\n- Greens on top\r\n\r\n### Dinner Meals:\r\n\r\n**Sheet Pan Dinners**\r\n- Chicken thighs\r\n- Sweet potatoes\r\n- Broccoli\r\n- Season and bake\r\n\r\n**Slow Cooker Meals**\r\n- Chili\r\n- Curry\r\n- Stew\r\n- Set and forget!\r\n\r\n## Storage Tips\r\n\r\n- Label containers with dates\r\n- Most meals last 3-4 days\r\n- Freeze extra portions\r\n- Keep dressings separate\r\n\r\n## My Weekly Schedule\r\n\r\n- **Sunday**: Prep and cook\r\n- **Monday-Wednesday**: Eat prepped meals\r\n- **Thursday**: Quick cook fresh\r\n- **Friday**: Leftovers or takeout\r\n- **Saturday**: Cook something fun\r\n\r\n---\r\n\r\n## Pro Tips\r\n\r\n1. Start with 3 days of prep\r\n2. Cook double portions\r\n3. Use similar ingredients\r\n4. Invest in good containers\r\n5. Keep it simple at first\r\n\r\n*What\'s your favorite meal prep recipe?*', '690f873c1a7ee_1762625340.png', '2025-11-08 18:09:00', '2025-11-08 18:09:00'),
(7, 11, 'The Future of Artificial Intelligence: What to Expect', '# AI is Transforming Our World\r\n\r\nArtificial Intelligence is no longer science fiction. It\'s here, and it\'s evolving rapidly.\r\n\r\n## Current State of AI\r\n\r\n### What AI Can Do Today:\r\n\r\n- **Natural Language Processing**: ChatGPT, Claude, and others can write, code, and converse\r\n- **Image Generation**: DALL-E, Midjourney create art from text\r\n- **Voice Recognition**: Siri, Alexa understand commands\r\n- **Autonomous Vehicles**: Self-driving cars are being tested\r\n- **Medical Diagnosis**: AI detects diseases from scans\r\n\r\n## AI in Different Industries\r\n\r\n### Healthcare\r\n- Early disease detection\r\n- Drug discovery\r\n- Personalized treatment plans\r\n- Robot-assisted surgery\r\n\r\n### Education\r\n- Personalized learning\r\n- Automated grading\r\n- Virtual tutors\r\n- Language learning apps\r\n\r\n### Finance\r\n- Fraud detection\r\n- Algorithmic trading\r\n- Credit scoring\r\n- Customer service chatbots\r\n\r\n### Entertainment\r\n- Content recommendations\r\n- Music composition\r\n- Movie script analysis\r\n- Video game NPCs\r\n\r\n## Challenges and Concerns\r\n\r\n### Ethical Issues:\r\n1. **Bias in AI**: Algorithms can perpetuate discrimination\r\n2. **Privacy**: Data collection concerns\r\n3. **Job Displacement**: Automation replacing workers\r\n4. **Deepfakes**: Misinformation risks\r\n5. **AI Safety**: Ensuring AI aligns with human values\r\n\r\n## The Road Ahead\r\n\r\n### Next 5 Years (2025-2030):\r\n- More capable AI assistants\r\n- AI in every smartphone\r\n- Advanced robotics\r\n- Better human-AI collaboration\r\n- Stricter AI regulations\r\n\r\n### Long-term Vision:\r\n- Artificial General Intelligence (AGI)?\r\n- AI solving climate change\r\n- Space exploration with AI\r\n- Healthcare revolution\r\n\r\n## How to Prepare\r\n\r\n### For Professionals:\r\n- Learn AI basics\r\n- Develop complementary skills\r\n- Stay updated on trends\r\n- Embrace lifelong learning\r\n\r\n### For Society:\r\n- Support ethical AI development\r\n- Demand transparency\r\n- Advocate for responsible use\r\n- Educate about AI literacy\r\n\r\n---\r\n\r\n## Conclusion\r\n\r\nAI is a tool - neither inherently good nor bad. How we develop and use it will determine its impact on humanity.\r\n\r\nThe future is exciting and uncertain. Let\'s shape it wisely.\r\n\r\n*What\'s your take on AI? Excited or concerned?*', NULL, '2025-11-08 18:13:54', '2025-11-08 18:14:20');

-- --------------------------------------------------------

--
-- Table structure for table `post_comments`
--

CREATE TABLE `post_comments` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `post_comments`
--

INSERT INTO `post_comments` (`id`, `post_id`, `user_id`, `comment`, `created_at`, `updated_at`) VALUES
(88, 1, 13, 'aaaaaaaaaaaaaaaaa', '2025-11-07 20:26:47', '2025-11-07 20:26:47'),
(91, 1, 12, 'Gghh', '2025-11-08 16:04:55', '2025-11-08 16:04:55'),
(92, 1, 14, 'good', '2025-11-08 17:57:03', '2025-11-08 17:57:03'),
(93, 2, 14, 'super', '2025-11-08 17:57:35', '2025-11-08 17:57:35'),
(94, 5, 15, 'nice', '2025-11-08 18:09:30', '2025-11-08 18:09:30'),
(95, 2, 15, 'nice', '2025-11-08 18:10:03', '2025-11-08 18:10:03'),
(97, 7, 16, 'good', '2025-11-08 18:53:16', '2025-11-08 18:53:16');

-- --------------------------------------------------------

--
-- Table structure for table `post_likes`
--

CREATE TABLE `post_likes` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `post_likes`
--

INSERT INTO `post_likes` (`id`, `post_id`, `user_id`, `created_at`) VALUES
(85, 1, 13, '2025-11-07 20:26:40'),
(88, 2, 13, '2025-11-07 20:32:34'),
(90, 1, 12, '2025-11-08 16:04:50'),
(91, 1, 14, '2025-11-08 17:56:57'),
(92, 2, 14, '2025-11-08 17:57:27'),
(93, 5, 14, '2025-11-08 18:02:39'),
(94, 6, 15, '2025-11-08 18:09:10'),
(95, 5, 15, '2025-11-08 18:09:34'),
(96, 2, 15, '2025-11-08 18:09:54'),
(97, 7, 11, '2025-11-08 18:14:26'),
(99, 7, 16, '2025-11-08 18:53:11'),
(100, 5, 16, '2025-11-08 19:03:36');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `email`, `profile_photo`, `password`, `role`, `created_at`) VALUES
(11, 'test1', 'test1@gmail.com', 'profile_11_1762448220.jpeg', '$2y$10$Ln7R.tfbtwX5iroUMaEkouwvuLIgVy/9AC7asDC.SlsNuWOlKLU0q', 'user', '2025-11-06 16:56:13'),
(12, 'test6', 'test6@gmail.com', 'profile_12_1762624460.png', '$2y$10$2RJgUInUgiizPQFkrQtT3eI0.uFNmnCYnagknVoQGXwVw9IW0azzy', 'user', '2025-11-07 02:19:48'),
(13, 'test5', 'test5@gmail.com', 'profile_13_1762547279.jpeg', '$2y$10$MzDcomUuYR6OOxrjawlbS.Gu1wKWYAIn6lIAn9yQnd6VvGHiPZpSG', 'user', '2025-11-07 19:30:31'),
(14, 'test2', 'test2@gmail.com', 'profile_14_1762624597.png', '$2y$10$Ki1BQIiFkRi.PhhdtbvQGuFkbIDzydmFYpShyUvAMABfyLoWqtK4e', 'user', '2025-11-08 17:55:36'),
(15, 'test3', 'test3@gmail.com', 'profile_15_1762625192.jpeg', '$2y$10$n5L.bHivgHuILNKN1gpRIe.IrY.FcEaNj3pl9ild3iwSzywejfIva', 'user', '2025-11-08 18:04:27'),
(16, 'demo', 'demo1@gmail.com', 'profile_16_1762628143.jpg', '$2y$10$j8dkog6E3Hkgg4mUHSLp7O9hKG.xX2O87RKcKv1AFbupssqRvPVLK', 'user', '2025-11-08 18:44:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blogPost`
--
ALTER TABLE `blogPost`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_blogPost_user` (`user_id`);

--
-- Indexes for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_post_id` (`post_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`post_id`,`user_id`),
  ADD KEY `idx_post_id` (`post_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blogPost`
--
ALTER TABLE `blogPost`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `post_comments`
--
ALTER TABLE `post_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `post_likes`
--
ALTER TABLE `post_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blogPost`
--
ALTER TABLE `blogPost`
  ADD CONSTRAINT `blogPost_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_blogPost_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD CONSTRAINT `fk_comments_post` FOREIGN KEY (`post_id`) REFERENCES `blogPost` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `blogPost` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `post_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD CONSTRAINT `fk_likes_post` FOREIGN KEY (`post_id`) REFERENCES `blogPost` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_likes_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_likes_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `blogPost` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `post_likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
