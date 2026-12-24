# Parte 2 · Revisión de código

**Veredicto: no debe salir a producción.** Permite robar los datos de todos los clientes y puede decirle a alguien que está asegurado cuando no lo está.

| # | Gravedad | Problema | Por qué importa | Quién |
|---|---|---|---|---|
| 1 | Crítica | Clave de la base y API key escritas en el código; la key también viaja en la URL | Quien vea el repositorio entra a producción y emite pólizas. Hay que cambiarlas, no solo borrarlas | Ambos |
| 2 | Crítica | Inyección SQL en la consulta por cédula y en el `UPDATE` | Con `' OR '1'='1` se obtienen las pólizas de todos | Ambos |
| 3 | Crítica | Marca `EMITIDA` sin revisar la respuesta de la aseguradora | Con un 503, el cliente cree tener un seguro que no existe | Ambos |
| 4 | Crítica | No hay autenticación | Con una cédula ajena se ven sus pólizas | Ambos |
| 5 | Alta | No evita la doble emisión ni guarda el número de póliza | Un doble clic emite dos, y no queda registro de cuál es | IA |
| 6 | Alta | No respeta el contrato: ruta y campos incorrectos | La integración no funcionaría | Ambos |
| 7 | Alta | Guarda la cédula y todos los headers en el log | Expone datos personales y sesiones | IA |
| 8 | Alta | No maneja caídas de red ni errores del `UPDATE` | La aseguradora emite y nosotros no nos enteramos | IA |
| 9 | Alta | La prima redondea a dólares enteros y omite el mínimo, los recargos y los USD 3 | El precio sale mal | Redondeo: ambos. Resto: IA |
| 10 | Media | No valida los datos, pone la cédula en la URL y usa `SELECT *` | Entra basura y sale más información de la necesaria | Ambos |
| 11 | Media | Entrega al cliente errores internos de la base y la respuesta cruda de la aseguradora | Da pistas a un atacante | Error de la base: IA. Respuesta: ambos |
| 12 | Baja | Usuario `admin`, una sola conexión, configuración fija y sin pruebas | Difícil de mantener y con más permisos de los necesarios | Configuración y pruebas: ambos. Resto: IA |

**Cómo se hizo:** la IA entregó primero la lista completa. Después revisé el código y señalé los marcados como "Ambos".

## Los tres que corregí

El código está en [corregido.js](corregido.js). Elegí estos porque causan robo de datos o una cobertura falsa:

1. **Claves en variables de entorno.** Además, hay que cambiar las que se filtraron.
2. **Consultas preparadas**, con `?`: el dato viaja aparte del SQL.
3. **Emisión segura:** aparta la cotización, llama con el contrato correcto y solo con 201 la marca `EMITIDA`. Con cualquier otra respuesta queda en `ERROR` y se puede reintentar.

**Por qué no la autenticación (#4):** es igual de grave, pero exige diseñar un login. En un caso real, bloquearía la salida a producción hasta resolverla.
