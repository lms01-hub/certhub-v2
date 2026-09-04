-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: certhub
-- ------------------------------------------------------
-- Server version	8.0.46-0ubuntu0.24.04.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'정보통신과','네트워크·서버·백엔드·금융IT 분야를 목표로 하는 학과','📡'),(2,'전자제어과','제어·자동화·PLC·임베디드 시스템 분야를 중심으로 배우는 학과','⚙️'),(3,'인공지능전자과','인공지능·임베디드·IoT·전자 시스템 융합 분야를 배우는 학과','🤖'),(4,'전자회로과','전자회로·반도체·PCB·전자기기 설계 분야를 중심으로 배우는 학과','🔧');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `certificates`
--

LOCK TABLES `certificates` WRITE;
/*!40000 ALTER TABLE `certificates` DISABLE KEYS */;
INSERT INTO `certificates` VALUES (1,1,'프로그래밍기능사','IT 기초 국가기술자격','easy','2026-07-22 11:19:25'),(2,1,'네트워크관리사','네트워크 구축 및 관리','normal','2026-07-22 11:19:25'),(3,1,'SQLD','데이터베이스 활용','normal','2026-07-22 11:19:25'),(4,1,'리눅스마스터','Linux 서버 운영','normal','2026-07-22 11:19:25'),(25,2,'자동화설비기능사','PLC와 자동화 제어, 생산 자동화 설비 운용에 필요한 실무 능력을 평가하는 자격증','normal','2026-08-10 11:28:43'),(26,2,'전기기능사','전기 설비와 전기회로의 설치·점검·유지보수에 필요한 실무 능력을 평가하는 자격증','normal','2026-08-10 11:28:43'),(27,2,'전자캐드기능사','전자회로도 작성과 PCB 설계 등 전자 CAD 활용 능력을 평가하는 자격증','normal','2026-08-10 11:28:43'),(28,3,'AICE','인공지능과 데이터 활용 능력을 평가하는 AI 역량 자격시험','normal','2026-08-10 11:28:43');
/*!40000 ALTER TABLE `certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `department_certificates`
--

LOCK TABLES `department_certificates` WRITE;
/*!40000 ALTER TABLE `department_certificates` DISABLE KEYS */;
INSERT INTO `department_certificates` VALUES (1,1),(2,1),(3,1),(4,1),(1,2),(1,3),(3,3),(1,4),(3,4),(2,25),(4,25),(2,26),(4,26),(2,27),(4,27),(3,28);
/*!40000 ALTER TABLE `department_certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `certificate_details`
--

LOCK TABLES `certificate_details` WRITE;
/*!40000 ALTER TABLE `certificate_details` DISABLE KEYS */;
INSERT INTO `certificate_details` VALUES (1,'프로그래밍 언어, 응용 소프트웨어 기초기술, SQL, 정보시스템의 기본 역량을 평가하는 국가기술자격입니다.','필기 객관식 + 실기 작업형','프로그래밍 언어\n응용SW 기초기술\nSQL 활용\n정보시스템 기초기술\n기초프로그래밍 실무',60,'필기 60분 / 실기 종목 기준에 따름','필기 60점 이상 / 실기 60점 이상','필기 14,500원 / 실기 17,200원','응시자격 제한 없음','한국산업인력공단','https://www.q-net.or.kr','기초가 있다면 약 1~2개월','프로그래밍과 IT 분야의 기본기를 쌓고 싶은 학생\n백엔드·소프트웨어·전산 직무를 준비하는 학생\n국가기술자격을 처음 준비하는 학생','소프트웨어 개발, 백엔드, 전산, 정보시스템 운영 등 IT 직무의 기초 역량을 보여주는 데 활용할 수 있습니다.','필기는 프로그래밍·SQL·IT 기본 개념을 먼저 정리하고 기출문제를 반복하는 것이 좋습니다.\n실기는 직접 코드를 작성하는 연습을 충분히 해야 합니다.'),(2,'네트워크 구축·운영과 TCP/IP, 네트워크 운영체제 등의 실무 능력을 평가하는 자격입니다.','2급 기준 필기 객관식 + 실기 작업형','네트워크 일반\nTCP/IP\nNOS\n네트워크 운용기기\n네트워크 구축 및 관리 실무',50,'필기 50분 / 실기 제한시간 내 작업 수행','필기·실기 합격기준은 시행기관 기준 적용','접수 시 시행기관 최신 수수료 확인','2급 응시자격 제한 없음','한국정보통신자격협회','https://www.icqa.or.kr','약 1~2개월','네트워크 엔지니어를 준비하는 학생\n서버·인프라·보안 분야에 관심 있는 학생\nTCP/IP와 네트워크 실습 역량을 키우고 싶은 학생','네트워크 엔지니어, 서버·인프라 운영, 정보보안, 전산 직무 등에서 네트워크 기본 역량을 증명하는 데 활용할 수 있습니다.','IP 주소와 서브넷, TCP/IP 개념을 확실히 이해하는 것이 중요합니다.\n필기 이후에는 라우터·서버 설정과 네트워크 명령어를 직접 연습하세요.'),(3,'데이터 모델링과 SQL 작성·활용 능력을 평가하는 국가공인 SQL 개발자 자격입니다.','필기 객관식','데이터 모델링의 이해\nSQL 기본 및 활용',50,'90분','총점 60점 이상 / 과목별 40% 미만 과락','접수 시 데이터자격시험 공식 사이트 최신 응시료 확인','응시자격 제한 없음','한국데이터산업진흥원','https://www.dataq.or.kr','약 3~6주','백엔드 개발자를 준비하는 학생\n데이터 엔지니어·데이터 분석 분야에 관심 있는 학생\n금융IT·DB 직무를 준비하는 학생','백엔드, 데이터 엔지니어링, 데이터 분석, 데이터베이스 운영, 금융IT 등 SQL 활용도가 높은 직무에서 활용할 수 있습니다.','SELECT 문법만 외우기보다 데이터 모델링과 JOIN, 서브쿼리, 그룹 함수의 원리를 이해하는 것이 중요합니다.\n개념 학습 후 기출문제를 반복하세요.'),(4,'리눅스 운영체제의 기본 사용법과 시스템·네트워크 운영 능력을 평가하는 공인민간자격입니다.','2급 기준 1차 온라인 객관식 + 2차 객관식','리눅스 일반\n리눅스 운영 및 관리\n리눅스 활용',50,'1차 60분 / 2차 100분','각 시험 60점 이상 / 2차 과목당 40% 미만 과락','2급 1차 22,000원 / 2차 44,000원','1차 제한 없음 / 2차는 1차 합격 후 2년 이내','한국정보통신진흥협회(KAIT)','https://www.ihd.or.kr','약 1~2개월','Linux 서버를 배우고 싶은 학생\n클라우드·서버·인프라 직무를 준비하는 학생\n백엔드 개발 환경을 깊게 이해하고 싶은 학생','Linux 서버 운영, 클라우드, 시스템 엔지니어, DevOps, 네트워크·보안 및 백엔드 개발 환경에서 활용할 수 있습니다.','명령어를 암기하는 것보다 실제 Linux 환경에서 직접 입력하면서 익히는 것이 좋습니다.\n파일 권한, 프로세스, 패키지, 네트워크 명령어를 집중적으로 공부하세요.'),(25,'자동화 설비의 기계·전기·제어 요소와 PLC를 활용한 자동화 시스템 운용 능력을 평가하는 국가기술자격입니다.','필기 객관식 + 실기 작업형','자동화설비\n기계요소 및 설계\n전기·전자 및 제어\nPLC 제어\n자동화설비 실무',60,'필기 60분 / 실기 작업형','필기 60점 이상 / 실기 60점 이상','필기 14,500원 / 실기 22,000원','응시자격 제한 없음','한국산업인력공단','https://www.q-net.or.kr','약 2~3개월','자동화·제어 분야를 준비하는 학생\nPLC와 스마트팩토리에 관심 있는 학생\n생산기술·설비 직무를 희망하는 학생','자동화제어, PLC, 스마트팩토리, 생산기술, 설비 유지보수 등의 직무에서 활용할 수 있습니다.','필기 개념과 함께 PLC 프로그램을 직접 작성하는 연습이 중요합니다.\n실기는 공개문제를 기반으로 반복 실습하는 것이 좋습니다.'),(26,'전기 설비와 기기의 설치·운전·보수에 필요한 기초 기술 능력을 평가하는 국가기술자격입니다.','필기 객관식 + 실기 작업형','전기이론\n전기기기\n전기설비\n전기설비작업',60,'필기 60분 / 실기 작업형','필기 60점 이상 / 실기 60점 이상','필기 14,500원 / 실기 106,200원','응시자격 제한 없음','한국산업인력공단','https://www.q-net.or.kr','약 2~4개월','전기·전자·제어 분야 학생\n전기설비와 생산기술 직무를 준비하는 학생\n전기 분야 국가기술자격을 시작하려는 학생','전기설비, 시설관리, 생산기술, 자동화설비, 전기 유지보수 등 다양한 산업현장에서 활용할 수 있습니다.','필기는 전기이론 계산 문제와 전기설비 규정을 반복해서 풀어야 합니다.\n실기는 배선 작업을 반복해 작업 속도와 정확도를 높이는 것이 중요합니다.'),(27,'전자회로를 설계하고 CAD 프로그램을 활용해 PCB 배치·배선 및 Artwork 작업을 수행하는 능력을 평가하는 국가기술자격입니다.','필기 객관식 + 실기 작업형','전기전자공학\n전자계산기 일반\n전자제도(CAD)\n전자회로 설계 및 PCB Artwork 실무',60,'필기 60분 / 실기 약 4시간','필기 60점 이상 / 실기 60점 이상','필기 14,500원 / 실기 22,000원','응시자격 제한 없음','한국산업인력공단','https://www.q-net.or.kr','약 2~3개월','전자회로·PCB 분야 학생\n전자 CAD 설계에 관심 있는 학생\n전자·반도체 분야 취업을 준비하는 학생','PCB 설계, 회로설계, 전자제품 개발, 전자·반도체 생산기술 및 테스트 분야에서 활용할 수 있습니다.','필기는 회로와 전자제도 기본 개념을 먼저 익히고,\n실기는 실제 CAD 프로그램을 사용해 회로도 작성부터 PCB 배치·배선까지 반복 연습하는 것이 중요합니다.'),(28,'AI 활용 역량을 단계별로 평가하는 인공지능 자격시험입니다.','AICE 등급별 실기 중심 시험','AI 기본 개념\n데이터 이해 및 처리\nAI 모델 활용\nAI 문제 해결',NULL,'등급별 시험시간 상이','등급별 기준 적용','등급별 응시료 상이','등급별 응시자격 기준 확인','AICE','https://aice.study','등급과 기초 수준에 따라 약 2~8주','AI와 데이터 활용 능력을 키우고 싶은 학생\n인공지능전자과 및 AI·데이터 진로를 준비하는 학생\nPython 또는 AI 도구 활용 경험을 쌓고 싶은 학생','AI·데이터 분석, 스마트 디바이스, IoT, 소프트웨어 개발 등 인공지능 활용 능력이 필요한 분야에서 활용할 수 있습니다.','응시할 AICE 등급을 먼저 정한 뒤 해당 등급의 출제범위에 맞춰 준비하세요.\n이론만 공부하기보다 실제 데이터를 이용해 문제를 해결하는 연습이 중요합니다.');
/*!40000 ALTER TABLE `certificate_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions`
(`id`,`department_id`,`certificate_id`,`question`,`choice1`,`choice2`,`choice3`,`choice4`,`answer`,`explanation`,`difficulty`,`created_at`)
VALUES (1,1,3,'PRIMARY KEY의 특징으로 올바른 것은?','NULL을 허용한다','중복을 허용한다','NULL과 중복을 허용하지 않는다','FOREIGN KEY와 같다',3,'PRIMARY KEY는 NULL과 중복을 허용하지 않는다.','easy','2026-07-22 11:23:50'),(2,1,3,'SQL에서 데이터를 조회하는 명령어는?','INSERT','UPDATE','DELETE','SELECT',4,'데이터 조회는 SELECT를 사용한다.','easy','2026-07-22 11:23:50'),(3,1,3,'데이터를 추가하는 SQL 명령어는?','INSERT','UPDATE','DELETE','SELECT',1,'새로운 데이터를 추가할 때 INSERT를 사용한다.','easy','2026-07-22 11:23:50'),(4,1,3,'데이터를 수정하는 SQL 명령어는?','UPDATE','DELETE','ALTER','SELECT',1,'기존 데이터를 수정할 때 UPDATE를 사용한다.','easy','2026-07-22 11:23:50'),(5,1,3,'데이터를 삭제하는 SQL 명령어는?','INSERT','DELETE','DROP','SELECT',2,'DELETE는 행을 삭제한다.','easy','2026-07-22 11:23:50'),(6,1,2,'IP 주소의 버전 중 가장 많이 사용하는 것은?','IPv2','IPv4','IPv5','IPv7',2,'현재 가장 널리 사용하는 것은 IPv4이다.','easy','2026-07-22 11:23:50'),(7,1,2,'OSI 7계층에서 네트워크 계층은?','2계층','3계층','4계층','5계층',2,'네트워크 계층은 3계층이다.','easy','2026-07-22 11:23:50'),(8,1,4,'Linux에서 현재 위치를 확인하는 명령어는?','pwd','dir','ls','cd',1,'pwd는 현재 디렉터리를 출력한다.','easy','2026-07-22 11:23:50'),(9,1,4,'Linux에서 파일 목록을 보는 명령어는?','pwd','ls','cd','mkdir',2,'ls는 파일 목록을 출력한다.','easy','2026-07-22 11:23:50'),(10,1,1,'\r\n\r\n정보처리기능사에서 사용하는 프로그래밍 언어가 아닌 것은? \r\n\r\n','Java','Python','HTML','Oracle',4,'\r\n\r\nOracle은 DBMS이다.\r\n\r\n','easy','2026-07-22 11:23:50');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-08-21 20:26:55
