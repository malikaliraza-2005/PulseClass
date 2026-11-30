USE pulse_class_db;

INSERT INTO instructors (name, email, password_hash) VALUES
  ('Demo Instructor', 'demo@pulseclass.test',
   '$2y$10$If4Y8l4/GrrsodFRncAcF.gOdAaNd1iqySLOGyJUAj.MR3dEGiqUK');

INSERT INTO lectures (instructor_id, title, lecture_code) VALUES
  (1, 'Web Technologies Lecture 5: PHP PDO and MySQL', 'K7QM3X');

INSERT INTO topics (lecture_id, topic_name) VALUES
  (1, 'PHP PDO Database Connection'),
  (1, 'SQL Injection Prevention'),
  (1, 'Password Hashing');
