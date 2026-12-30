-- Importar en promotion_system si la base ya existe. Se puede repetir.
-- Texto de las respuestas automáticas. Los enlaces van entre la respuesta y la despedida,
-- y {artista} se cambia por el artista de la campaña.
SET NAMES utf8mb4;
UPDATE `respuestas_plantillas` SET
  `respuesta` = 'Hola:\n\nMuchas gracias por su respuesta y por su interés en mi música. Le comparto lo que me pidió:',
  `despedida` = 'Si llega a pasar el tema o a escribir sobre él, avíseme, por favor: me encantará compartirlo.\n\nSaludos cordiales,\n{artista}'
  WHERE `idioma` = 'esp';
UPDATE `respuestas_plantillas` SET
  `respuesta` = 'Bonjour,\n\nMerci beaucoup pour votre réponse et pour l’intérêt que vous portez à ma musique. Voici ce que vous m’avez demandé :',
  `despedida` = 'Si vous diffusez le morceau ou si vous en parlez, n’hésitez pas à me le dire : je serai ravi de le partager.\n\nBien cordialement,\n{artista}'
  WHERE `idioma` = 'fr';
UPDATE `respuestas_plantillas` SET
  `respuesta` = 'Hello,\n\nThank you very much for your reply and for your interest in my music. Here is what you asked for:',
  `despedida` = 'If you end up playing the track or writing about it, please let me know. I’d be glad to share it.\n\nKind regards,\n{artista}'
  WHERE `idioma` = 'en';
UPDATE `respuestas_plantillas` SET
  `respuesta` = 'Здравствуйте!\n\nБольшое спасибо за ответ и за интерес к моей музыке. Отправляю то, о чём вы просили:',
  `despedida` = 'Если композиция прозвучит в эфире или вы напишете о ней, пожалуйста, дайте мне знать — я с радостью поделюсь ссылкой.\n\nС уважением,\n{artista}'
  WHERE `idioma` = 'ru';
UPDATE `respuestas_plantillas` SET
  `respuesta` = 'Добрий день!\n\nЩиро дякую за відповідь і за інтерес до моєї музики. Надсилаю те, про що ви просили:',
  `despedida` = 'Якщо композиція прозвучить в ефірі або ви напишете про неї, будь ласка, дайте мені знати — я з радістю поділюся посиланням.\n\nЗ повагою,\n{artista}'
  WHERE `idioma` = 'uk';
UPDATE `respuestas_plantillas` SET
  `respuesta` = '안녕하세요.\n\n답장 주셔서, 그리고 제 음악에 관심을 가져 주셔서 진심으로 감사합니다. 요청하신 자료를 보내 드립니다.',
  `despedida` = '혹시 방송이나 지면에 소개해 주시게 되면 알려 주세요. 저도 기쁜 마음으로 공유하겠습니다.\n\n감사합니다.\n{artista} 드림'
  WHERE `idioma` = 'ko';
UPDATE `respuestas_plantillas` SET
  `respuesta` = 'ご担当者様\n\nこのたびはご返信いただき、また私の音楽に関心をお寄せいただき、誠にありがとうございます。ご依頼いただいた資料をお送りいたします。',
  `despedida` = '番組や記事でご紹介いただける際は、お知らせいただけますと幸いです。こちらでも喜んで共有させていただきます。\n\nどうぞよろしくお願いいたします。\n{artista}'
  WHERE `idioma` = 'jp';
