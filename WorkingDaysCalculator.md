# WorkingDaysCalculator



## Overview

We should create a standalone PHP library for calculating working days and holidays/days off in Bulgaria according to Bulgarian regulations. Calculations should be available for year, month, week or couple of selected months.



## Requirements and minimal dependencies

PHP ^8.2, composer, Carbon 



## Code requirements

The library should use Carbon for better readability and for non-reinventing the wheel about dates calculations. We should avoid associative PHP arrays usage and implement model classes wherever possible. Code should be easy to use, flexible and readable. It should be aligned with SOLID principles with clean architecture. Where multiple options could be returned or provided, you should implement PHP Enums.



## Features

-  The library should provide opportunity to be used along with calendar creation workflows
- Should be able to provide the working days in month, respectively to give the days off including weekends and celebrations/official holidays in Bulgaria - i.e. May 2026 has 18 working days
- Should be able to provide the working hours in day - given that the standard workday duration is 8 hours; also in month, in period of dates (by start date and end date), in year. Same applies for working days and days off calculations.



## Working days and holidays calculations

We consider working days the weekdays between monday and friday with 8 hours day, respectively 40 hours a week. However, we should exclude from this days the holidays/days off.

### Fixed Days Off 

The holidays in Bulgaria are primarily regulated in article 154 of Labor Code:

```
Празнични дни

Чл. 154. (Изм. и доп. - ДВ, бр. 30 от 1990 г., изм. - ДВ, бр. 27 от 1991 г., изм. - ДВ, бр. 104 от 1991 г., изм. - ДВ, бр. 88 от 1992 г., изм. - ДВ, бр. 2 от 1996 г.) (1) (Доп. - ДВ, бр. 22 от 1998 г., изм. и доп. - ДВ, бр. 56 от 1998 г., доп. - ДВ, бр. 108 от 1998 г., изм. - ДВ, бр. 15 от 2010 г., изм. - ДВ, бр. 107 от 2020 г.) Официални празници са:
1 януари - Нова година;
3 март - Ден на Освобождението на България от османско иго - национален празник;
1 май - Ден на труда и на международната работническа солидарност;
6 май - Гергьовден, Ден на храбростта и Българската армия;
24 май - Ден на светите братя Кирил и Методий, на българската азбука, просвета и култура и на славянската книжовност;
6 септември - Ден на Съединението;
22 септември - Ден на Независимостта на България;
1 ноември - Ден на народните будители - неприсъствен за всички учебни заведения;
24 декември - Бъдни вечер, 25 и 26 декември - Рождество Христово;
Велики петък, Велика събота и Великден - неделя и понеделник, които в съответната година са определени за празнуването му.
(2) (Нова - ДВ, бр. 105 от 2016 г., в сила от 01.01.2017 г.) Когато официалните празници по ал. 1, с изключение на Великденските празници, съвпадат със събота и/или неделя, първият или първите два работни дни след тях са неприсъствени.
(3) (Доп. - ДВ, бр. 52 от 2004 г., в сила от 01.08.2004 г., изм. - ДВ, бр. 15 от 2010 г., предишна ал. 2, изм. - ДВ, бр. 105 от 2016 г., в сила от 01.01.2017 г.) Министерският съвет може да обявява еднократно и други дни за неприсъствени за оказване на обществена почит към важни исторически, политически, културни или други особено значими събития, както и дни за честване на определени професии и за оказване на признателност.
```

You must pay attention to paragraph 2 of the cited article which provides that "Когато официалните празници по ал. 1, с изключение на Великденските празници, съвпадат със събота и/или неделя, първият или първите два работни дни след тях са неприсъствени." Therefore, you must check in your calculations if the day off is in Saturday or Sunday, and to select the Monday and eventually Tuesday as day off.  



### Dynamic days off

#### Easter

Some celebrations are not fixed and they tend to change each year. This is the case with the Easter holidays. You must implement an algorithm for calculating the Easter holidays according to the Orthodox Church. 

If the calculations for checking the days of the Easter are too complicated, you should use as reference this list: http://5ko.free.fr/bg/easter.php

In any case, you should create tests that checks the results of the calculations against the data in the referenced list.

#### Days off announced by the government

We cannot know in advance which days could be announced for free days additionally. So we must provide an ability through the library API to specify one or more days off before the calculation.



### Bonus feature - calculating deadlines

According to the art. 60 of Civil procedural code of Bulgaria, the terms are calculated as follows:

```
Изчисляване на сроковете

Чл. 60. (1) Срокът се изчислява по години, месеци, седмици и дни.
(2) Срокът, който се брои на години, изтича в съответния ден на последната година, а ако месецът в последната година няма съответно число, срокът изтича в последния му ден.
(3) Срокът, който се брои на месеци, изтича на съответното число на последния месец, а ако последният месец няма съответно число, срокът изтича в последния му ден.
(4) Срокът, който се брои на седмици, изтича в съответния ден на последната седмица.
(5) Срокът, който се брои на дни, се изчислява от деня, следващ този, от който започва да тече срокът, и изтича в края на последния ден.
(6) Когато последният ден от срока е неприсъствен, срокът изтича в първия следващ присъствен ден.
```

So we must provide a function for calculating the date of the end of a period/term according to the rules above by setting the initial date - the date of which the term/period commences. This functionality should be available for calculating periods of all the types above - years, months, weeks, days. 



## Tests

You must test the results against the data in those reference calendar, which we now, calculates the working days and hours accurately: https://kik-info.com/spravochnik/calendar/2025/ and https://kik-info.com/spravochnik/calendar/2026/ (for 2025 and 2026 years respectively).



## README

Create readme with the standard contents including: overview, features, quick installation steps - by using composer when the library is only locally available, and by using composer when the library is uploaded to packagist; usage instructions.





