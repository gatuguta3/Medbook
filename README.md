## Backend (Laravel)

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

All the Apis are called from the laravel app named backend-app

## Frontend (React)

<p align="center"><a href="https://githubusercontent.com" alt="React Logo" width="100" height="100">
The React app is lablled frontend

## Procedure
. I first took two days to learn a react , farmiliarized myself with its architecture . Then build a one page that communicates with the backend.
. Then developed the backend with Laravel where i built a couple of apis to work with the front end application.

All the API'S provided in the backend consist of functionality and  CRUD operations.

## Running the application
-Backend : Create the mysql table (medbook)
           Perform the necessary migrations

-Frontend : With node set up in your machine run (npm i)
            Access the front end in port (5173)

## Technical decisions
-For front end I wasnt really farmiliar with REACT but i took the time to farmilirize with it and built with it
-Chose to create the backend with LARAVEL because of its clean architecture
- For styling I went with TAILWIND CSS  since its my most preffered styling library

## Testing

-Wrote a couple of unit tests for :
        Queue controller
        Customer model
-Most of the tests were developed using LLMs
 FRONTEND
    I made test data that i used to test error handling state management and whether my page was robust

 BACKEND
    After creating the backend I made tests using curl on my terminal to see my api responses
    Made changes to my conditions to see if my controller worked well



## Completeness of work , Assumptions and Limitations
- The assignment itself is wholly complete in regards with the assesment documentation provided . But I highly believe there is still room for improvement to   make the small solution more robust
- ASSUMPTION : is that the small application runs as a standalone
- LIMITATION : For the small solution to be integrated within a larger some changes have to be done to make the application more compatible

## Improvements 
- Introduction of authentication parameters to protect customers data when fetching for lists.
- Since I used indexes in my customers ID in the queue I would achieve protection aganist multiple requests on serving customers by restrictiong the number of indexes allowed to have the status "Being served " to only one 

## Mobile application development 
- I am not new to mobile development (FLUTTER) and I would be open to contribute to projects on the same especially on integrations with third party apis.
- Below are github links to the mobile applications I have done 
        :  PHP Api integration  -  https://github.com/gatuguta3/Exen-Limited-Admin-Web-Application
        :  Mobile application  -   https://github.com/gatuguta3/Exen-Limited-Mobile-Application
                                        version 1 - https://github.com/gatuguta3/exen_app (My first flutter app running but can crush anytime)

- Other design practicing mobile developemnt with FLUTTER
        :   https://github.com/gatuguta3/Group-reservations


## Assistant tool used
-LLM : Deepseek 
            Used for general troubleshooting and general development 
- Documentaions : LARAVEL documentation
                  REACT documentation
        Both documentations was used for better understaning of both architectures


