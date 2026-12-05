# Requirements and Project Scope

## Project
Hotel Room Booking System

## Main users
- Customer
- Hotel Owner / Admin

## External services planned
- Payment service for demo bKash and Visa/Mastercard flows
- Email service for booking confirmation

## Customer requirements
1. A customer can create an account and log in.
2. A customer can browse hotels.
3. A customer can search hotels by name or city.
4. A customer can view hotel details and available room information.
5. A customer can submit a room booking.
6. A customer can view booking history and cancel an eligible booking.
7. A customer can make a demo payment.
8. A customer can receive a booking confirmation email.

## Owner / Admin requirements
1. An owner or admin can log in.
2. An owner or admin can add and update hotel information.
3. An owner or admin can add and update rooms.
4. An owner or admin can view and manage bookings.

## Non-functional requirements
- Pages should be easy to use and responsive.
- Passwords must be stored as hashes.
- Database queries must use prepared statements.
- User input must be validated.
- Access to owner functions must be restricted by role.
- The system should avoid overlapping confirmed reservations.

## Current implementation boundary
The initial code package implements the public homepage, customer registration/login/logout, hotel search, hotel listing, hotel details and the database foundation. Booking processing, payment processing, email sending, owner dashboard and room-management screens remain to be implemented.

## Out of scope
- Native Android or iOS application
- Real payment processing using live merchant credentials
- Storing full card numbers, CVV or payment PINs
- Advanced loyalty or predictive analytics
