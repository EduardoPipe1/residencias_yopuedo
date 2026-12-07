<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Solicitudes</title>
    <style>
        @page { margin: 38pt 42pt 20pt 42pt; size: letter portrait; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 10.5pt; color: #000; margin: 0; }
        .hoja { position: relative; page-break-after: always; }
        .hoja.ultima { page-break-after: auto; }
        .logo { position: absolute; top: -26pt; left: -26pt; width: 155pt; }
        .encabezado { text-align: center; font-weight: bold; font-size: 10pt; margin-left: 120pt; margin-right: 40pt; }
        .encabezado p { margin: 0 0 6pt 0; }
        .folio { text-align: center; font-weight: bold; font-size: 10pt; margin: 14pt 0 26pt 0; }
        .folio .numero { font-size: 8pt; }
        .linea { display: inline-block; border-bottom: 0.8pt solid #000; height: 10pt; vertical-align: bottom; }
        .intro { line-height: 20pt; text-align: justify; margin: 0 0 8pt 0; }
        table.campos { width: 100%; border-collapse: collapse; }
        table.campos td { padding: 0 0 7pt 0; vertical-align: bottom; white-space: nowrap; }
        .b { font-weight: bold; }
        .titulo { text-align: center; font-weight: bold; text-decoration: underline; margin: 12pt 0 10pt 0; }
        .inciso { margin: 0 0 1pt 20pt; padding-left: 18pt; text-indent: -18pt; text-align: justify; }
        .acomp { line-height: 13pt; }
        .opciones span { font-style: italic; text-decoration: underline; }
        .cajas { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 10pt; }
        .cajas td.caja { width: 46%; border: 0.8pt solid #000; padding: 2pt 6pt; vertical-align: top; text-align: justify; }
        .atentamente { text-align: center; font-weight: bold; margin: 14pt 0 60pt 0; }
        .firma { text-align: center; font-weight: bold; margin-bottom: 6pt; }
        .leyenda { text-align: center; font-style: italic; font-size: 7.5pt; margin: 0 50pt; }
        a { color: #0000EE; font-style: italic; text-decoration: underline; }
    </style>
</head>
<body>
@foreach($folios as $folio)
    <div class="hoja {{ $loop->last ? 'ultima' : '' }}">
        <img class="logo" src="{{ public_path('imagen/solicitud_logo.png') }}">

        <div class="encabezado">
            <p>Anexo 2</p>
            <p>Solicitud Guanajuato, Gobierno de la Gente</p>
        </div>

        <div class="folio">
            Folio: &nbsp; IDSE &nbsp;<span class="numero">{{ $folio }}</span>&nbsp; Fecha: <span class="linea" style="width: 18pt;"></span>/<span class="linea" style="width: 26pt;"></span>/{{ substr($folio, 0, 4) }}
        </div>

        <p class="intro">
            Por medio del presente yo, C. <span class="linea" style="width: 318pt;"></span> solicito
            ser considerado para recibir <span class="b">«capacitación»</span> del Programa <span class="b">«Yo Puedo, Guanajuato Puede»</span>, y para tal efecto
            proporciono los siguientes datos personales:
        </p>

        <table class="campos">
            <tr>
                <td style="width: 65%;"><span class="b">CURP</span>: |@for($i = 0; $i < 18; $i++)__|@endfor</td>
                <td><span class="b">Sexo</span>: &nbsp;M( &nbsp;&nbsp;&nbsp; ) &nbsp;&nbsp; H( &nbsp;&nbsp;&nbsp; )</td>
            </tr>
        </table>
        <table class="campos" style="margin-top: 6pt;">
            <tr><td>
                <span class="b">Calle:</span> &nbsp;&nbsp;<span class="linea" style="width: 185pt;"></span>
                &nbsp;<span class="b">No.</span>&nbsp; <span class="b">Ext.</span><span class="linea" style="width: 40pt;"></span><span class="b">No.</span>&nbsp; <span class="b">Int.</span><span class="linea" style="width: 45pt;"></span><span class="b">C.P.</span> <span class="linea" style="width: 50pt;"></span>
            </td></tr>
            <tr><td>
                <span class="b">Colonia:</span> &nbsp;&nbsp;&nbsp;<span class="linea" style="width: 200pt;"></span>
                &nbsp;&nbsp;<span class="b">Localidad:</span> &nbsp;&nbsp;<span class="linea" style="width: 160pt;"></span>
            </td></tr>
            <tr><td>
                <span class="b">Municipio:</span><span class="linea" style="width: 245pt;"></span> <span class="b">Estado:</span> <span style="text-decoration: underline;">Guanajuato</span><span class="linea" style="width: 60pt;"></span>
            </td></tr>
            <tr><td>
                <span class="b">Teléfono fijo:</span> <span class="linea" style="width: 175pt;"></span><span class="b">Celular:</span> <span class="linea" style="width: 185pt;"></span>
            </td></tr>
            <tr><td>
                <span class="b">Correo electrónico</span> (<i>opcional</i>)<span class="b">:</span> <span class="linea" style="width: 205pt;"></span>
            </td></tr>
        </table>

        <div class="acomp">
            <span class="b">Nombre completo del acompañante</span> <i>(opcional)</i><span class="b">:</span><br>
            A este acto me acompaña C.<span class="linea" style="width: 245pt;"></span> a quien reconozco como<br>
            <span class="opciones">( &nbsp;)<span>Padre</span> ( &nbsp;)<span>Madre</span> ( &nbsp;)<span>Tutor(a) legal</span> ( &nbsp;)<span>Tutor</span> ( &nbsp;)<span>Acompañante</span> ( &nbsp;)<span>Informante adecuado</span> ( &nbsp;)<span>No aplica</span>.</span>
        </div>

        <div class="titulo">DECLARO BAJO PROTESTA DE DECIR VERDAD:</div>
        <div style="margin-right: 60pt;">
            <div class="inciso">a)&nbsp;&nbsp;&nbsp; Que todo lo manifestado en la solicitud y documentación entregada o llenada son datos verídicos, auténticos y fidedignos, así como la firma o huella dactilar que aparece en el presente documento.</div>
            <div class="inciso">b)&nbsp;&nbsp;&nbsp; Que cumpliré con lo establecido en las Reglas de Operación del Programa, y demás normativa aplicable.</div>
            <div class="inciso">c)&nbsp;&nbsp;&nbsp; Que el ingreso mensual total percibido en mi familia es insuficiente para cubrir las necesidades humanas básicas de los integrantes de mi hogar.</div>
        </div>

        <div class="titulo" style="margin-top: 14pt;">CONSENTIMIENTO PARA EL TRATAMIENTO DE DATOS PERSONALES</div>
        <p style="margin: 0 0 8pt 0;">Manifiesto que he leído y acepto el aviso de privacidad, el cual tuve a la vista y continuará a mi disposición en la página institucional en Internet <a>https://desarrollosocial.guanajuato.gob.mx/programas/</a>, por lo que:</p>
        <div class="inciso">a)&nbsp;&nbsp;&nbsp; Que acepto recibir información de Gobierno del Estado de Guanajuato en domicilio y datos de contacto proporcionados;</div>

        <table class="cajas">
            <tr>
                <td class="caja">( &nbsp;&nbsp;&nbsp; ) Sí otorgo mi consentimiento para el tratamiento de mis datos personales y para recibir información de Gobierno del Estado.</td>
                <td style="width: 8%;"></td>
                <td class="caja">( &nbsp;&nbsp;&nbsp; ) No otorgo mi consentimiento para el tratamiento de mis datos personales, ni para recibir información de Gobierno del Estado.</td>
            </tr>
        </table>

        <div class="atentamente">ATENTAMENTE</div>
        <div class="firma">Nombre, firma o huella dactilar de la persona solicitante, tutor(a) o acompañante</div>
        <div class="leyenda">«Este programa es público, ajeno a cualquier partido político. Queda prohibido su uso para fines distintos al desarrollo social». «Los trámites de acceso a los apoyos económicos de los Programas Sociales son gratuitos, personales e intransferibles»</div>
    </div>
@endforeach
</body>
</html>
