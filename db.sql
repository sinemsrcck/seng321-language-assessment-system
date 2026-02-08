-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1:3307
-- Üretim Zamanı: 17 Oca 2026, 09:45:41
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `language_platform`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `ai_recommendations`
--

CREATE TABLE `ai_recommendations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `based_on_assessment_id` int(11) DEFAULT NULL,
  `cefr_level` enum('A1','A2','B1','B2','C1','C2') DEFAULT NULL,
  `ielts_estimate` varchar(30) DEFAULT NULL,
  `toefl_estimate` varchar(30) DEFAULT NULL,
  `summary` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `ai_recommendations`
--

INSERT INTO `ai_recommendations` (`id`, `user_id`, `based_on_assessment_id`, `cefr_level`, `ielts_estimate`, `toefl_estimate`, `summary`, `created_at`) VALUES
(1, 16, 2, 'A1', 'N/A (Below 1.0)', 'N/A (Below 5)', 'Your current listening score of 20.00% indicates a very strong need to build foundational listening comprehension skills. At the A1 level, the focus must be on understanding very slow, clear, and simple speech related to immediate needs and familiar topics. You need consistent exposure to basic vocabulary and sentence structures.', '2026-01-16 20:16:44'),
(2, 16, 3, 'B1', '4.0 - 5.0', '46 - 71', 'Based on your recent tests (last 3 attempts) • Estimated CEFR: B1 • Weak areas: LISTENING, GRAMMAR • Avg scores: LISTENING ~ 10.00% | GRAMMAR ~ 60.00%', '2026-01-17 00:10:13'),
(3, 16, 6, 'A1', '1.0 - 1.5', '5 - 15', 'Your current listening skills are at the A1 beginner level (30% score). This means you can understand very simple, slow speech, usually related to immediate needs or familiar topics. We need to focus heavily on basic vocabulary recognition and recognizing short, clear phrases.', '2026-01-17 01:18:47');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `ai_recommendation_items`
--

CREATE TABLE `ai_recommendation_items` (
  `id` int(11) NOT NULL,
  `recommendation_id` int(11) NOT NULL,
  `resource_id` int(11) DEFAULT NULL,
  `category` enum('GRAMMAR','VOCAB','READING','LISTENING','SPEAKING','WRITING') NOT NULL,
  `item_title` varchar(200) DEFAULT NULL,
  `item_url` varchar(500) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `priority` tinyint(4) NOT NULL DEFAULT 3,
  `resource_kind` enum('VIDEO','QUIZ','PRACTICE','ARTICLE','EXAM','TASK') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `ai_recommendation_items`
--

INSERT INTO `ai_recommendation_items` (`id`, `recommendation_id`, `resource_id`, `category`, `item_title`, `item_url`, `reason`, `priority`, `resource_kind`) VALUES
(1, 1, 5, 'LISTENING', NULL, NULL, 'Listen and Repeat: Basic Greetings and Introductions', 1, NULL),
(2, 1, 5, 'LISTENING', NULL, NULL, 'Identify Key Numbers (0-20) and Colors', 1, NULL),
(3, 1, 5, 'LISTENING', NULL, NULL, 'Watch Very Short, Simple Animated Dialogues (with subtitles ON)', 2, NULL),
(4, 1, 5, 'LISTENING', NULL, NULL, 'Review 5 Simple A1 Verbs (e.g., be, have, go, like, want) in context', 2, NULL),
(5, 2, 4, 'GRAMMAR', NULL, NULL, 'Work on GRAMMAR () for 10–15 minutes.', 1, NULL),
(6, 3, NULL, 'LISTENING', NULL, NULL, 'Listen and Repeat: Basic Greetings and Introductions', 1, NULL),
(7, 3, NULL, 'LISTENING', NULL, NULL, 'Vocabulary Building: Numbers, Colors, and Family Words', 1, NULL),
(8, 3, NULL, 'LISTENING', NULL, NULL, 'Short Audio Comprehension: Following Simple Commands (e.g., \'Stand up,\' \'Open the book\')', 2, NULL),
(9, 3, NULL, 'LISTENING', NULL, NULL, 'Review of Basic Sentence Structures (Subject-Verb-Object)', 2, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `ai_results`
--

CREATE TABLE `ai_results` (
  `id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `model` varchar(64) NOT NULL,
  `result_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`result_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `assessments`
--

CREATE TABLE `assessments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category` enum('GRAMMAR','VOCAB','READING','LISTENING','SPEAKING','WRITING') NOT NULL,
  `level` enum('A1','A2','B1','B2','C1','C2') DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `assessments`
--

INSERT INTO `assessments` (`id`, `user_id`, `category`, `level`, `started_at`, `submitted_at`) VALUES
(1, 16, 'LISTENING', 'A1', '2026-01-16 22:41:09', '2026-01-16 22:41:09'),
(2, 16, 'LISTENING', 'A1', '2026-01-16 22:41:36', '2026-01-16 22:41:36'),
(3, 16, 'GRAMMAR', 'B1', '2026-01-17 02:28:30', '2026-01-17 02:28:30'),
(4, 16, 'GRAMMAR', 'A1', '2026-01-17 04:15:46', '2026-01-17 04:15:46'),
(5, 16, 'LISTENING', 'A1', '2026-01-17 04:16:37', '2026-01-17 04:16:37'),
(6, 16, 'LISTENING', 'A1', '2026-01-17 04:17:13', '2026-01-17 04:17:13');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `assessment_answers`
--

CREATE TABLE `assessment_answers` (
  `id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `question_index` int(11) NOT NULL,
  `question_text` text DEFAULT NULL,
  `answer_text` longtext DEFAULT NULL,
  `is_correct` tinyint(4) DEFAULT NULL,
  `correct_answer` text DEFAULT NULL,
  `explanation` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `assessment_answers`
--

INSERT INTO `assessment_answers` (`id`, `attempt_id`, `question_index`, `question_text`, `answer_text`, `is_correct`, `correct_answer`, `explanation`, `created_at`) VALUES
(1, 2, 1, 'What is the main topic?', 'Exercise benefits', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(2, 2, 2, 'When do many people exercise?', 'Morning', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(3, 2, 3, 'What releases chemicals that make us happy?', 'Eating', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(4, 2, 4, 'Do you need a gym to exercise?', 'Yes, always', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(5, 2, 5, 'What is a good way to start exercising?', 'Never start', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(6, 2, 6, 'What is better than no exercise?', 'Eating', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(7, 2, 7, 'What can be great exercise?', 'Only running', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(8, 2, 8, 'What should you do gradually?', 'Decrease exercise', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(9, 2, 9, 'What helps us stay strong?', 'Sleeping', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(10, 2, 10, 'What is the key message?', 'Only exercise in gyms', NULL, NULL, NULL, '2026-01-16 22:41:09'),
(21, 4, 1, 'What is the planned destination for the weekend trip?', 'A seaside town', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(22, 4, 2, 'Why is the speaker suggesting they avoid central hotels?', 'They are too noisy.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(23, 4, 3, 'Where should they look for accommodation instead?', 'A friend\'s apartment.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(24, 4, 4, 'Why is driving not recommended for traveling to Brighton?', 'The train is faster and less stressful.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(25, 4, 5, 'How long does the train journey take?', 'Less than one hour.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(26, 4, 6, 'When is the Brighton Pier scheduled to be visited?', 'Saturday afternoon.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(27, 4, 7, 'What is the weather expected to be like during the pier visit?', 'Sunny.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(28, 4, 8, 'What unique attraction is planned for Sunday morning?', 'The art gallery.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(29, 4, 9, 'What should travelers remember to pack because of the sea?', 'Sunscreen.', NULL, NULL, NULL, '2026-01-17 04:16:37'),
(30, 4, 10, 'What time should everyone meet at the station on Friday?', '8:30 AM.', NULL, NULL, NULL, '2026-01-17 04:16:37');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `assessment_attempts`
--

CREATE TABLE `assessment_attempts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('listening','speaking','writing') NOT NULL,
  `part` tinyint(4) DEFAULT NULL,
  `status` enum('in_progress','submitted','evaluated') NOT NULL DEFAULT 'in_progress',
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `submitted_at` datetime DEFAULT NULL,
  `duration_seconds` int(11) NOT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `assessment_attempts`
--

INSERT INTO `assessment_attempts` (`id`, `user_id`, `type`, `part`, `status`, `started_at`, `submitted_at`, `duration_seconds`, `meta_json`) VALUES
(1, 16, 'listening', 1, 'in_progress', '2026-01-16 01:43:12', NULL, 600, '{\"preview_seconds\":10,\"questions_count\":10,\"level\":\"intermediate_easy\"}'),
(2, 16, 'listening', 1, 'submitted', '2026-01-16 22:41:09', '2026-01-16 22:41:36', 600, '{\"preview_seconds\":10,\"questions_count\":10,\"level\":\"intermediate_easy\"}'),
(3, 16, 'speaking', NULL, 'in_progress', '2026-01-17 04:11:57', NULL, 150, '{\"prep_seconds\":10,\"questions_count\":5}'),
(4, 16, 'listening', 1, 'submitted', '2026-01-17 04:16:37', '2026-01-17 04:17:13', 600, '{\"preview_seconds\":10,\"questions_count\":10,\"level\":\"intermediate_easy\"}');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `assessment_results`
--

CREATE TABLE `assessment_results` (
  `id` int(11) NOT NULL,
  `assessment_id` int(11) NOT NULL,
  `correct_count` int(11) NOT NULL DEFAULT 0,
  `wrong_count` int(11) NOT NULL DEFAULT 0,
  `score_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `cefr_estimate` enum('A1','A2','B1','B2','C1','C2') DEFAULT NULL,
  `feedback_summary` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `assessment_results`
--

INSERT INTO `assessment_results` (`id`, `assessment_id`, `correct_count`, `wrong_count`, `score_percent`, `cefr_estimate`, `feedback_summary`, `created_at`) VALUES
(1, 1, 0, 100, 0.00, 'A1', '{\"correct\":0,\"total\":10}', '2026-01-16 19:41:09'),
(2, 2, 2, 98, 20.00, 'A1', '{\"correct\":2,\"total\":10}', '2026-01-16 19:41:36'),
(3, 3, 6, 4, 60.00, 'B1', '{\"correct\":6,\"total\":10,\"percent\":60}', '2026-01-16 23:28:30'),
(4, 4, 1, 9, 10.00, 'A1', '{\"correct\":1,\"total\":10,\"percent\":10}', '2026-01-17 01:15:46'),
(5, 5, 3, 97, 30.00, 'A1', '{\"correct\":3,\"total\":10}', '2026-01-17 01:16:37'),
(6, 6, 3, 97, 30.00, 'A1', '{\"correct\":3,\"total\":10}', '2026-01-17 01:17:13');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `assessment_uploads`
--

CREATE TABLE `assessment_uploads` (
  `id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `kind` enum('speaking_audio') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `mime_type` varchar(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `due_date` datetime DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `assignments`
--

INSERT INTO `assignments` (`id`, `class_id`, `instructor_id`, `title`, `description`, `due_date`, `is_published`, `created_at`) VALUES
(1, 1, 10, 'Writing', 'Write an essay about animals. (Min 450 word)', '2002-01-13 00:00:00', 0, '2026-01-16 17:41:34');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `assignment_files`
--

CREATE TABLE `assignment_files` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `stored_name` varchar(255) NOT NULL,
  `mime_type` varchar(80) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `size_bytes` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `title` varchar(160) NOT NULL,
  `class_code` char(8) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `classes`
--

INSERT INTO `classes` (`id`, `instructor_id`, `title`, `class_code`, `is_active`, `created_at`) VALUES
(1, 10, 'ABC', 'Q29VDEP3', 1, '2026-01-16 02:23:02'),
(2, 10, 'DEF', 'ENG-QDMC', 1, '2026-01-16 18:29:18');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `class_join_requests`
--

CREATE TABLE `class_join_requests` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `class_join_requests`
--

INSERT INTO `class_join_requests` (`id`, `class_id`, `student_id`, `status`, `requested_at`) VALUES
(1, 1, 19, 'pending', '2026-01-16 16:08:44');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `class_members`
--

CREATE TABLE `class_members` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `instructor_invite_codes`
--

CREATE TABLE `instructor_invite_codes` (
  `id` int(11) NOT NULL,
  `code` varchar(32) NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `used_by_user_id` int(11) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_by_admin_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `category` enum('GRAMMAR','VOCAB','READING','LISTENING','SPEAKING','WRITING') NOT NULL,
  `resource_kind` varchar(30) DEFAULT NULL,
  `level` enum('A1','A2','B1','B2','C1','C2') DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `url` varchar(500) DEFAULT NULL,
  `source` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `resources`
--

INSERT INTO `resources` (`id`, `category`, `resource_kind`, `level`, `title`, `url`, `source`, `created_at`) VALUES
(1, 'READING', NULL, 'A1', 'Short Reading: Daily Routines', 'https://learnenglish.britishcouncil.org/skills/reading', 'British Council', '2026-01-16 19:53:46'),
(2, 'READING', NULL, 'B1', 'Reading: News and Media', 'https://learnenglish.britishcouncil.org/skills/reading', 'British Council', '2026-01-16 19:53:46'),
(3, 'VOCAB', NULL, 'A2', 'Vocabulary: Everyday Words', 'https://www.vocabulary.com/', 'Vocabulary.com', '2026-01-16 19:53:46'),
(4, 'GRAMMAR', NULL, 'B1', 'Grammar: Tenses Review', 'https://www.perfect-english-grammar.com/', 'Perfect English Grammar', '2026-01-16 19:53:46'),
(5, 'LISTENING', NULL, 'A2', 'Listening: Simple Conversations', 'https://learnenglish.britishcouncil.org/skills/listening', 'British Council', '2026-01-16 19:53:46'),
(6, 'LISTENING', 'VIDEO', NULL, 'Basic Greetings & Introductions (Video)', 'https://www.youtube.com/results?search_query=basic+english+greetings+a1', NULL, '2026-01-16 20:52:08'),
(7, 'LISTENING', 'VIDEO', NULL, 'Numbers 0-20 Listening (Practice)', 'https://www.youtube.com/results?search_query=english+numbers+0-20+listening+a1', NULL, '2026-01-16 20:52:08'),
(8, 'LISTENING', 'VIDEO', NULL, 'A1 Simple Dialogues (Video)', 'https://www.youtube.com/results?search_query=a1+english+dialogue+listening+subtitles', NULL, '2026-01-16 20:52:08'),
(9, 'GRAMMAR', 'VIDEO', NULL, 'A1 Common Verbs Practice', 'https://www.youtube.com/results?search_query=a1+common+verbs+practice', NULL, '2026-01-16 20:52:08'),
(10, 'LISTENING', 'VIDEO', 'A1', 'Basic Greetings – Video Lesson', 'https://www.youtube.com/watch?v=K2r2s5Zy5fQ', 'YouTube', '2026-01-16 20:59:34'),
(11, 'LISTENING', 'EXAM', 'A1', 'A1 Listening Mini Test (Greetings)', 'https://learnenglish.britishcouncil.org/skills/listening/a1-listening', 'British Council', '2026-01-16 20:59:34'),
(12, '', 'PRACTICE', 'A1', 'Numbers 0–20 Vocabulary Practice', 'https://www.esl-lab.com/vocabulary/numbers/', 'ESL Lab', '2026-01-16 20:59:34'),
(13, '', 'ARTICLE', 'A1', 'Colors Vocabulary Flashcards', 'https://www.vocabulary.cl/english/colors.htm', 'Vocabulary.cl', '2026-01-16 20:59:34'),
(14, 'GRAMMAR', 'ARTICLE', 'A1', 'Verb “To Be” (am / is / are)', 'https://learnenglish.britishcouncil.org/grammar/a1-a2-grammar/to-be', 'British Council', '2026-01-16 20:59:34'),
(15, 'GRAMMAR', 'EXAM', 'A1', 'A1 Grammar Quiz – To Be', 'https://test-english.com/grammar-points/a1/to-be-am-is-are/', 'Test-English', '2026-01-16 20:59:34'),
(16, 'LISTENING', 'VIDEO', 'A1', 'Basic Greetings Video', 'https://www.youtube.com/watch?v=example1', 'YouTube', '2026-01-16 23:10:31'),
(17, 'LISTENING', 'QUIZ', 'A1', 'Greetings Listening Quiz', 'https://learnenglish.britishcouncil.org/skills/listening/a1-listening', 'British Council', '2026-01-16 23:10:31'),
(18, 'LISTENING', 'PRACTICE', 'A1', 'Numbers 0–20 Listening', 'https://www.esl-bits.net/', 'ESL Bits', '2026-01-16 23:10:31'),
(19, 'LISTENING', 'VIDEO', 'A1', 'Simple Dialogues (Subtitles)', 'https://www.youtube.com/watch?v=example2', 'YouTube', '2026-01-16 23:10:31');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `todos`
--

CREATE TABLE `todos` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `completed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `priority` enum('High','Medium','Low') NOT NULL DEFAULT 'Medium'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `todos`
--

INSERT INTO `todos` (`id`, `user_id`, `title`, `is_done`, `completed`, `created_at`, `priority`) VALUES
(1, 16, 'Test must be done', 0, 0, '2026-01-16 22:56:34', 'High'),
(2, 16, 'Writing', 0, 0, '2026-01-16 22:56:52', 'Low'),
(3, 16, 'DO', 0, 0, '2026-01-17 00:04:08', 'Medium');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `education_level` varchar(100) DEFAULT NULL,
  `email` varchar(190) NOT NULL,
  `institution` varchar(150) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('ADMIN','INSTRUCTOR','LEARNER') NOT NULL DEFAULT 'LEARNER',
  `cefr_level` enum('A1','A2','B1','B2','C1','C2') DEFAULT NULL,
  `ielts_estimate` varchar(30) DEFAULT NULL,
  `toefl_estimate` varchar(30) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password_plain` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `users`
--

INSERT INTO `users` (`id`, `name`, `education_level`, `email`, `institution`, `password_hash`, `role`, `cefr_level`, `ielts_estimate`, `toefl_estimate`, `reset_token`, `reset_token_expiry`, `active`, `created_at`, `password_plain`) VALUES
(1, 'Admin', NULL, 'admin@test.com', NULL, '$2y$10$ddqojy.OdgZfyWh8ki2G8OIXi3YIr2oPd/T5vtQGWrN83EJ9X7xOG', 'ADMIN', NULL, NULL, NULL, NULL, NULL, 1, '2025-12-30 23:45:04', NULL),
(4, 'zeynep', NULL, 'zeynep@seray.com', NULL, '$2y$10$FPKg.Zm2nLAtvXeSGBBC0eKXeUP.mkpdb3XyYlHJehR59uHcXJOu6', 'LEARNER', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 14:07:24', '123456'),
(6, 'sinem', NULL, 'sinem@sinem.com', NULL, '$2y$10$gDteXXVWnB23Q1e.zrR6B.7qBlX79osHt5Qke53KNbENNcj9wdzP.', 'ADMIN', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 14:20:02', '123456'),
(8, 'admin', NULL, 'admin@testadmin.com', NULL, '$2y$10$zqCHi0vVvbETSGGYTrT6u.dpKTlYkS2.as4IW0fapMdd5yDC8MjC.', 'ADMIN', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 14:21:01', '123abc'),
(10, 'Paşa', 'High School', 'p@gmail.com', 'NNM', '$2y$10$n4s1T7NFVwddz5zYzKganeY35dOLwOlwI3UNBhKFNq1rzs8HYdTxa', 'INSTRUCTOR', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 15:01:22', NULL),
(12, 'Ali Veli', NULL, 'ali@test.com', NULL, '$2y$10$3C4kTEHGBEty5esKip7V0u8.mfqpIBCv0oxDtfwIOzxAjZEWlJ.Oy', 'LEARNER', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 18:54:18', NULL),
(13, 'Ayşe Demir', NULL, 'ayse@test.com', NULL, '$2y$10$guT/vfTXxNr4M0oKKI9z5ObWozO.3TNAl5YOKclChiLDCKqRtFPBS', 'INSTRUCTOR', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 18:54:19', NULL),
(14, 'Test Admin', NULL, 'testadmin@test.com', NULL, '$2y$10$PSZ0l3k.VG8v0E/SzTdOje2voReEKazYpCJuN/zdBrlhErp0WG47y', 'ADMIN', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 18:54:19', NULL),
(15, 'Gizem', NULL, 'gizem@gmail.com', NULL, '$2y$10$xaj4U/ahu1PYR0LUQWn9NeT/rFeGpdqgKeMSy7ELVFZgsCeLZcFtK', 'INSTRUCTOR', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 19:01:32', 'Paşa1234'),
(16, 'Sinem', NULL, 's@gmail.com', NULL, '$2y$10$E2cngirgpwEG.Yqsu/RuRO0XBkFq2lDv3G.Fua08KCtZr82snyJDm', 'LEARNER', 'A1', '3', '20', NULL, NULL, 1, '2026-01-15 20:15:47', 'S1234567'),
(17, 'Badem', NULL, 'b@gmail.com', NULL, '$2y$10$hQYhruCtf4gQeQFltNJ5EuQyBSwtmp7WAluYSPcv3GPsk71GAHPYi', 'LEARNER', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 22:58:45', 'B1234567'),
(19, 'Imported Learner 19', NULL, 'imported19@local.test', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'LEARNER', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-16 19:21:14', NULL),
(20, 'Hüseyin', NULL, 'h@gmail.com', NULL, '$2y$10$1vOYaBOhodmLCgXRdzgEj.1whnmx9v76Q/OyU023TTfEimI9RcXKu', 'LEARNER', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-16 23:35:03', NULL),
(21, 'Veli', NULL, 'veli@test.com', NULL, '$2y$10$oEjr/oOLLmnCYibyn6Bu8Oua.XTqneH.eAZE/bhyJ7wHtRDP.MRUm', 'LEARNER', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-16 23:38:16', NULL),
(22, 'Havva Y?ld?z', NULL, 'havva@test.com', NULL, '$2y$10$UEcJHAskpxzhnkOmFH.EcezgG5TJCETmK2m.a.cx9VFrnE5rc83bm', 'INSTRUCTOR', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-16 23:38:16', NULL);

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `ai_recommendations`
--
ALTER TABLE `ai_recommendations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `based_on_assessment_id` (`based_on_assessment_id`);

--
-- Tablo için indeksler `ai_recommendation_items`
--
ALTER TABLE `ai_recommendation_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `recommendation_id` (`recommendation_id`),
  ADD KEY `resource_id` (`resource_id`);

--
-- Tablo için indeksler `ai_results`
--
ALTER TABLE `ai_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attempt_id` (`attempt_id`);

--
-- Tablo için indeksler `assessments`
--
ALTER TABLE `assessments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Tablo için indeksler `assessment_answers`
--
ALTER TABLE `assessment_answers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_attempt_q` (`attempt_id`,`question_index`);

--
-- Tablo için indeksler `assessment_attempts`
--
ALTER TABLE `assessment_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `type` (`type`,`part`);

--
-- Tablo için indeksler `assessment_results`
--
ALTER TABLE `assessment_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assessment_id` (`assessment_id`);

--
-- Tablo için indeksler `assessment_uploads`
--
ALTER TABLE `assessment_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attempt_id` (`attempt_id`);

--
-- Tablo için indeksler `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `instructor_id` (`instructor_id`);

--
-- Tablo için indeksler `assignment_files`
--
ALTER TABLE `assignment_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Tablo için indeksler `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `class_code` (`class_code`),
  ADD KEY `instructor_id` (`instructor_id`);

--
-- Tablo için indeksler `class_join_requests`
--
ALTER TABLE `class_join_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Tablo için indeksler `class_members`
--
ALTER TABLE `class_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_member` (`class_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Tablo için indeksler `instructor_invite_codes`
--
ALTER TABLE `instructor_invite_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `fk_invite_used_by` (`used_by_user_id`),
  ADD KEY `fk_invite_created_by` (`created_by_admin_id`);

--
-- Tablo için indeksler `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resources_lookup` (`level`,`category`,`resource_kind`);

--
-- Tablo için indeksler `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Tablo için indeksler `todos`
--
ALTER TABLE `todos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Tablo için indeksler `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_reset_token` (`reset_token`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `ai_recommendations`
--
ALTER TABLE `ai_recommendations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `ai_recommendation_items`
--
ALTER TABLE `ai_recommendation_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Tablo için AUTO_INCREMENT değeri `ai_results`
--
ALTER TABLE `ai_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `assessments`
--
ALTER TABLE `assessments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Tablo için AUTO_INCREMENT değeri `assessment_answers`
--
ALTER TABLE `assessment_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- Tablo için AUTO_INCREMENT değeri `assessment_attempts`
--
ALTER TABLE `assessment_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Tablo için AUTO_INCREMENT değeri `assessment_results`
--
ALTER TABLE `assessment_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Tablo için AUTO_INCREMENT değeri `assessment_uploads`
--
ALTER TABLE `assessment_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `assignment_files`
--
ALTER TABLE `assignment_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `class_join_requests`
--
ALTER TABLE `class_join_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `class_members`
--
ALTER TABLE `class_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `instructor_invite_codes`
--
ALTER TABLE `instructor_invite_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Tablo için AUTO_INCREMENT değeri `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `todos`
--
ALTER TABLE `todos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `ai_recommendations`
--
ALTER TABLE `ai_recommendations`
  ADD CONSTRAINT `ai_recommendations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_recommendations_ibfk_2` FOREIGN KEY (`based_on_assessment_id`) REFERENCES `assessments` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `ai_recommendation_items`
--
ALTER TABLE `ai_recommendation_items`
  ADD CONSTRAINT `ai_recommendation_items_ibfk_1` FOREIGN KEY (`recommendation_id`) REFERENCES `ai_recommendations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_recommendation_items_ibfk_2` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `ai_results`
--
ALTER TABLE `ai_results`
  ADD CONSTRAINT `ai_results_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `assessment_attempts` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `assessments`
--
ALTER TABLE `assessments`
  ADD CONSTRAINT `assessments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `assessment_answers`
--
ALTER TABLE `assessment_answers`
  ADD CONSTRAINT `assessment_answers_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `assessment_attempts` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `assessment_results`
--
ALTER TABLE `assessment_results`
  ADD CONSTRAINT `assessment_results_ibfk_1` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `assessment_uploads`
--
ALTER TABLE `assessment_uploads`
  ADD CONSTRAINT `assessment_uploads_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `assessment_attempts` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `assignment_files`
--
ALTER TABLE `assignment_files`
  ADD CONSTRAINT `fk_assignment_files_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `class_join_requests`
--
ALTER TABLE `class_join_requests`
  ADD CONSTRAINT `class_join_requests_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_join_requests_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `class_members`
--
ALTER TABLE `class_members`
  ADD CONSTRAINT `class_members_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_members_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `instructor_invite_codes`
--
ALTER TABLE `instructor_invite_codes`
  ADD CONSTRAINT `fk_invite_created_by` FOREIGN KEY (`created_by_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_invite_used_by` FOREIGN KEY (`used_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `todos`
--
ALTER TABLE `todos`
  ADD CONSTRAINT `todos_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
