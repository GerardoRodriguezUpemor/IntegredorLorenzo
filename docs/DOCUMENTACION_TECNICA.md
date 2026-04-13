# Documentación Técnica: SkillReserve co

## 2. Introducción y Planteamiento del problema

### 2.1 Introducción
En la actualidad, la educación independiente y la oferta de servicios profesionales requieren plataformas digitales eficientes que conecten a los especialistas con sus clientes potenciales. **SkillReserve co** nace como una solución digital integral diseñada para facilitar la oferta, gestión, reserva y pago de cursos o servicios (como clases de barbería, colorimetría, entre otros). A través de una arquitectura moderna, separa claramente las lógicas de negocio para tres tipos de actores: Administradores, Proveedores (Especialistas) y Clientes (Estudiantes), brindando un flujo transparente desde la publicación de un servicio hasta la generación de un comprobante de pago en PDF.

### 2.2 Planteamiento del problema
Muchos profesionales independientes (proveedores) gestionan sus cursos, horarios y finanzas a través de medios informales (redes sociales, hojas de cálculo, mensajes de texto), lo que genera:
1. **Desorganización y sobreventa:** Dificultad para controlar el cupo máximo de los asistentes (limitado estrictamente a 1 persona por sesión/curso en el nuevo modelo).
2. **Falta de visibilidad financiera:** Los proveedores no tienen una manera rápida de ver sus ingresos generados ni la lista de sus suscriptores pagados.
3. **Escasa confianza y formalidad:** Los clientes no reciben comprobantes profesionales al realizar un pago.
4. **Ausencia de un filtro de calidad:** No hay un administrador que audite qué contenidos se están subiendo a la red.

SkillReserve co resuelve estos problemas centralizando la validación de cursos, el control estricto de cupos, pagos simulados y el rastreo de ingresos en una sola aplicación web estructurada.

---

## 3. Arquitectura y Modelado

### 3.1 Arquitectura WEB
La aplicación funciona bajo una arquitectura Cliente-Servidor (basada en API REST) fuertemente desacoplada.

```mermaid
flowchart TD
    %% Componentes
    subgraph Frontend [Aplicación Cliente - React.js + Vite]
        UI[Interfaces Web / Navegador]
        State[Manejo de Estados]
    end

    subgraph Backend [Servidor - Laravel 11 API]
        Controller[Controladores REST]
        Middleware[Seguridad X-User-Id y Roles]
        PDF[Generador de PDFs DOMPDF]
    end

    subgraph Database [Capa de Datos]
        Mongo[(MongoDB NoSQL)]
    end

    %% Conexiones
    Usuario((Usuario)) -->|Interactúa| UI
    UI <--> State
    State -->|Fetch HTTP/REST Puerto 5173 -> 8000| Middleware
    Middleware --> Controller
    Controller --> PDF
    Controller <-->|BSON / Consultas Anidadas | Mongo
```

**Componentes Físicos:**
*   **Cliente / Dispositivo del Usuario:** Navegador web (Chrome, Firefox, Safari) que procesa y renderiza la interfaz de usuario.
*   **Servidor de Aplicación (Backend):** Servidor local/remoto ejecutando PHP (Laravel 11) que atiende las peticiones HTTP por el puerto 8000.
*   **Servidor de Base de Datos:** Servidor de MongoDB (NoSQL) alojado localmente o en la nube (MongoDB Atlas) que despacha consultas en el puerto 27017.

**Componentes Lógicos:**
*   **Frontend (React.js + Vite):** Subsistema encargado de la capa de presentación (UI). Gestiona el estado local, las vistas y consume el Backend vía peticiones `fetch`.
*   **Backend (Laravel API):** Subsistema encargado de la lógica de negocio, seguridad, autenticación (vía Custom Headers) y generación de reportes PDF. 
*   **Base de Datos (MongoDB):** Capa persistente de datos orientada a documentos (JSON/BSON), permitiendo alta flexibilidad en campos anidados.

### 3.2 Diagramas de caso de uso
(Descripción estructurada de las funciones principales integradas en la aplicación web)

```mermaid
flowchart LR
    %% Actores
    C((Cliente))
    P((Proveedor))
    A((Administrador))

    subgraph "Sistema: SkillReserve co"
        %% Casos de Uso Cliente
        UC1([Explorar Catálogo])
        UC2([Reservar y Pagar Curso])
        UC3([Descargar Recibo PDF])
        UC4([Ver Mis Cursos])

        %% Casos de Uso Proveedor
        UC5([Crear Nuevo Curso])
        UC6([Proponer Fechas y Horarios])
        UC7([Visualizar Ingresos Financieros])
        UC8([Ver Lista de Suscriptores])

        %% Casos de Uso Administrador
        UC9([Aprobar o Rechazar Cursos])
        UC10([Validar Accesos y Usuarios])
    end

    %% Relaciones Cliente
    C --> UC1
    C --> UC2
    C --> UC3
    C --> UC4

    %% Relaciones Proveedor
    P --> UC5
    P --> UC6
    P --> UC7
    P --> UC8

    %% Relaciones Administrador
    A --> UC9
    A --> UC10
```

*   **Caso de Uso: Cliente**
    *   `Explorar Catálogo`: El cliente navega por los cursos disponibles.
    *   `Reservar y Pagar Curso`: Selecciona un curso, elige un horario, realiza el pago simulado (Stripe) y el sistema lo marca como `PAID`. (Limitado a 1 cupo).
    *   `Descargar Recibo`: Generar y descargar el comprobante en formato PDF.
*   **Caso de Uso: Proveedor (Profesor)**
    *   `Crear Curso`: Llena el formulario de un curso nuevo; este entra en estado de `DRAFT` o `PENDING`.
    *   `Gestión de Horarios`: Propone fechas para sus cursos.
    *   `Visualizar Finanzas`: Accede a un panel que calcula automáticamente sus ingresos generados multiplicando el precio del curso por la cantidad de citas pagadas existentes.
*   **Caso de Uso: Administrador**
    *   `Aprobar / Rechazar Cursos`: Revisa que el contenido del proveedor cumpla los estándares de calidad.

### 3.3 Arquitectura navegacional
El enrutamiento está gestionado por el frontend usando `react-router-dom`:

```mermaid
graph TD
    Public[🌐 Público] --> Home[/ Landing Page / Catálogo /]
    Public --> Auth[/ Portal de Autenticación /]
    
    Auth -->|Login Exitoso| Router{Enrutador de Reglas}
    
    Router -->|Rol: CLIENT| ClienteRoot
    Router -->|Rol: PROVIDER| ProveedorRoot
    Router -->|Rol: ADMIN| AdminRoot

    subgraph "Rutas del Cliente (/client/*)"
        direction TB
        ClienteRoot((Inicio Cliente))
        DashboardCli[/ Panel de Cliente (Mis Cursos) /]
        Checkout[/ Checkout (Pago /:id) /]
        ClienteRoot --> DashboardCli
        ClienteRoot --> Checkout
    end

    subgraph "Rutas del Proveedor (/provider/*)"
        direction TB
        ProveedorRoot((Inicio Proveedor))
        DashboardProv[/ Panel de Control Proveedor /]
        Creacion[/ Creación de Cursos /]
        ProveedorRoot --> DashboardProv
        DashboardProv --> Creacion
    end

    subgraph "Rutas del Administrador (/admin/*)"
        direction TB
        AdminRoot((Inicio Admin))
        DashboardAdmin[/ Aprobación de Cursos /]
        AdminRoot --> DashboardAdmin
    end
```

**Rutas Protegidas:**

### 3.4 Diseño de base de datos
Dado que se utiliza MongoDB (NoSQL), la base de datos no es relacional por tablas bajo el modelo tradicional SQL, pero podemos representarla de manera lógica a través de un diagrama Entidad-Relación (E-R) enfocado en colecciones y documentos estructurados (BSON), apoyado por el paquete `mongodb/laravel-mongodb`. Se utilizan 4 colecciones principales en la arquitectura moderna de la app:

```mermaid
erDiagram
    USERS {
        ObjectId _id PK
        string name
        string email
        string password
        string role "ADMIN, PROVIDER, CLIENT"
    }
    
    COURSES {
        ObjectId _id PK
        ObjectId provider_id FK "Ref: Users"
        string name
        float price
        string status
        array groups "Subdocumento embebido"
    }
    
    CITAS {
        ObjectId _id PK
        ObjectId user_id FK "Ref: Users"
        ObjectId course_id FK "Ref: Courses"
        string group_id
        string status "PENDING, PAID"
        float frozen_price
    }
    
    PAGOS {
        ObjectId _id PK
        ObjectId cita_id FK "Ref: Citas"
        float amount
        string method
    }

    %% Relaciones Lógicas (Foreign Keys en BSON)
    USERS ||--o{ COURSES : "Un Proveedor crea (1:N)"
    USERS ||--o{ CITAS : "Un Cliente reserva (1:N)"
    COURSES ||--o{ CITAS : "Tiene reservas (1:N)"
    CITAS ||--|| PAGOS : "Se liquida con (1:1)"
```

1.  **`users`**: Almacena clientes, proveedores y admins.
    *   `_id`, `name`, `email`, `password`, `role` (ADMIN, PROVIDER, CLIENT), `specialty`.
2.  **`courses`**: Almacena los servicios. Posee sub-documentos embebidos para optimizar lecturas.
    *   `_id`, `provider_id` (ref: users), `name`, `price`, `status`.
    *   Array Anidado `groups`: `[ { id, name, max_capacity: 1, current_count, schedule_options: [ { date, votes } ] } ]`
3.  **`citas`**: Registro unificado y rastreable para las reservas.
    *   `_id`, `user_id` (cliente), `course_id`, `group_id`, `status` (PENDING/PAID), `frozen_price` (histórico del precio original al comprar).
4.  **`pagos`**: Colección transaccional de los pagos.
    *   `_id`, `cita_id`, `amount`, `method` (simulated_stripe).

---

## 4. Desarrollo Técnico

### 4.1 Desarrollo Front-end
El proyecto se construyó con **React 18** empaquetado mediante **Vite**. 

**Pasos para la creación y gestión de sesiones:**
1. Todo se inicia con la inicialización del proyecto:
   `npm create vite@latest client -- --template react`
   `npm install react-router-dom lucide-react`
2. **Creación de sesión:** La aplicación gestiona una sesión sin estado ("stateless") basada en identificadores únicos que imitan un Token JWT. En este caso, al iniciar sesión, se almacena el objeto de usuario y el ID en el Estado Local / Context / LocalStorage y se inyecta en cada solicitud HTTP bajo un header HTTP llamado `X-User-Id`.
3. Ejecución del entorno:
   `npm run dev` (Levanta el entorno en el puerto 5173).

### 4.2 Middleware
En el backend, se implementaron Middlewares esenciales:
*   **`SimpleAuth`**: Extrae el encabezado `X-User-Id`, localiza al usuario correspondiente en la base de datos NoSQL y lo inyecta como contexto autorizado genérico.
*   **`RoleMiddleware`**: Valida que la propiedad `role` del usuario corresponda al endpoint solicitado (ej: Evitar que un CLIENT acceda a las rutas de PROVIDER).

**Uso de API's en el sistema:**
1.  **API Interna de Generación de PDFs (DOMPDF):** Funciona como un servicio renderizador interno (a través de `barryvdh/laravel-dompdf`). Al llamar a `/receipt`, este servicio recibe variables anidadas desde la BBDD (`frozen_price`, `schedule_options`, etc.), renderiza y descarga en HTML/CSS estructurado.
2.  **API Frontend-Backend REST**: La arquitectura entera del backend es un proveedor de API RESTful que emite JSON estándar y códigos de estado HTTP semánticos (200, 201, 403, 404, 409).
3.  *(Mención)* **Exchange/Financial API:** Como se describe en las rutas `Route::get('/exchange-rate', ...)`, se incorporan servicios para consultar lógicas de tipo de cambio y de cobros (como la simulación de Stripe).

### 4.3 Desarrollo Back-end
Construido sobre **Laravel 11**, se aprovechó el ORM Eloquent adaptado para NoSQL:
*   **Conexión a Base de Datos:** Se instaló mediante el comando `composer require mongodb/laravel-mongodb`. Se configuró la variable de entorno `DB_CONNECTION=mongodb` junto con el DSN de conexión en `database.php`.
*   Se usaron **Seeders** (`php artisan db:seed`) para limpiar y construir un estado de pruebas determinista (un cliente vacío, un admin y un proveedor con cursos).
*   **Roles en Sistema:** 
    *   `ADMIN` (Aprobaciones maestro).
    *   `PROVIDER` (Profesor/Servicio, crea la oferta).
    *   `CLIENT` (Estudiante, compra bajo límite de `max_capacity = 1`).

---

## 5. Usabilidad e Identidad Visual

### 5.1 Usabilidad
Se implementaron diversos aspectos enfocados en la experiencia del usuario (UX) para hacer la plataforma altamente predictiva e intuitiva:

1.  **Feedback en Tiempo Real (Toasts/Alerts):** Cada vez que un proveedor crea un curso o un cliente descarga un recibo en formato PDF, el sistema proporciona confirmaciones visuales inmediatas. *Justificación:* Evita duplicidad de acciones y confusión del usuario sobre si su clic funcionó o no.
2.  **Manejo de Estados Vacíos (Null states):** Si el panel de finanzas del proveedor no tiene ventas u alumnos, en lugar de crashear por valores `undefined` (como el previo ID no encontrado), muestra un estado de "0 Generados". *Justificación:* Reduce la frustración general de errores y pantallas rotas.
3.  **Botones de "Llamada a la Acción" (Call to Action) Contrastantes:** El cliente observa claramente con iconos descriptivos opciones como "Recibo PDF" usando la librería de íconos `Lucide-React`. *Justificación:* El usuario relaciona de inmediato el ícono y el color con la tarea final del flujo.
4.  **Separación Estricta de Paneles (Role-based Routing):** Un cliente jamás ve variables confusas de creación de clases o ganancias; su interfaz solo muestra "Mis Cursos". *Justificación:* Mantiene un entorno limpio y libre de distracciones visuales o cognitivas innecesarias según el perfil de visita.
5.  **Automatización de Cálculos Financieros:** Al proveedor no se le obliga a llevar cuentas. El dashboard consulta directamente la base de datos NoSQL de `Citas`, mapea los alumnos, suma el `frozen_price` histórico y arroja el total ingresado sin intervención manual. *Justificación:* Otorga alto valor al producto ahorrando tiempo y carga administrativa para el especialista.
