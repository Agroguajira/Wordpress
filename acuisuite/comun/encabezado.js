//---------------------------------------------------------------------
//
// QR Code Generator for JavaScript
//
// Copyright (c) 2009 Kazuhiko Arase
//
// URL: http://www.d-project.com/
//
// Licensed under the MIT license:
//  http://www.opensource.org/licenses/mit-license.php
//
// The word 'QR Code' is registered trademark of
// DENSO WAVE INCORPORATED
//  http://www.denso-wave.com/qrcode/faqpatent-e.html
//
//---------------------------------------------------------------------

var qrcode = function() {

  //---------------------------------------------------------------------
  // qrcode
  //---------------------------------------------------------------------

  /**
   * qrcode
   * @param typeNumber 1 to 40
   * @param errorCorrectionLevel 'L','M','Q','H'
   */
  var qrcode = function(typeNumber, errorCorrectionLevel) {

    var PAD0 = 0xEC;
    var PAD1 = 0x11;

    var _typeNumber = typeNumber;
    var _errorCorrectionLevel = QRErrorCorrectionLevel[errorCorrectionLevel];
    var _modules = null;
    var _moduleCount = 0;
    var _dataCache = null;
    var _dataList = [];

    var _this = {};

    var makeImpl = function(test, maskPattern) {

      _moduleCount = _typeNumber * 4 + 17;
      _modules = function(moduleCount) {
        var modules = new Array(moduleCount);
        for (var row = 0; row < moduleCount; row += 1) {
          modules[row] = new Array(moduleCount);
          for (var col = 0; col < moduleCount; col += 1) {
            modules[row][col] = null;
          }
        }
        return modules;
      }(_moduleCount);

      setupPositionProbePattern(0, 0);
      setupPositionProbePattern(_moduleCount - 7, 0);
      setupPositionProbePattern(0, _moduleCount - 7);
      setupPositionAdjustPattern();
      setupTimingPattern();
      setupTypeInfo(test, maskPattern);

      if (_typeNumber >= 7) {
        setupTypeNumber(test);
      }

      if (_dataCache == null) {
        _dataCache = createData(_typeNumber, _errorCorrectionLevel, _dataList);
      }

      mapData(_dataCache, maskPattern);
    };

    var setupPositionProbePattern = function(row, col) {

      for (var r = -1; r <= 7; r += 1) {

        if (row + r <= -1 || _moduleCount <= row + r) continue;

        for (var c = -1; c <= 7; c += 1) {

          if (col + c <= -1 || _moduleCount <= col + c) continue;

          if ( (0 <= r && r <= 6 && (c == 0 || c == 6) )
              || (0 <= c && c <= 6 && (r == 0 || r == 6) )
              || (2 <= r && r <= 4 && 2 <= c && c <= 4) ) {
            _modules[row + r][col + c] = true;
          } else {
            _modules[row + r][col + c] = false;
          }
        }
      }
    };

    var getBestMaskPattern = function() {

      var minLostPoint = 0;
      var pattern = 0;

      for (var i = 0; i < 8; i += 1) {

        makeImpl(true, i);

        var lostPoint = QRUtil.getLostPoint(_this);

        if (i == 0 || minLostPoint > lostPoint) {
          minLostPoint = lostPoint;
          pattern = i;
        }
      }

      return pattern;
    };

    var setupTimingPattern = function() {

      for (var r = 8; r < _moduleCount - 8; r += 1) {
        if (_modules[r][6] != null) {
          continue;
        }
        _modules[r][6] = (r % 2 == 0);
      }

      for (var c = 8; c < _moduleCount - 8; c += 1) {
        if (_modules[6][c] != null) {
          continue;
        }
        _modules[6][c] = (c % 2 == 0);
      }
    };

    var setupPositionAdjustPattern = function() {

      var pos = QRUtil.getPatternPosition(_typeNumber);

      for (var i = 0; i < pos.length; i += 1) {

        for (var j = 0; j < pos.length; j += 1) {

          var row = pos[i];
          var col = pos[j];

          if (_modules[row][col] != null) {
            continue;
          }

          for (var r = -2; r <= 2; r += 1) {

            for (var c = -2; c <= 2; c += 1) {

              if (r == -2 || r == 2 || c == -2 || c == 2
                  || (r == 0 && c == 0) ) {
                _modules[row + r][col + c] = true;
              } else {
                _modules[row + r][col + c] = false;
              }
            }
          }
        }
      }
    };

    var setupTypeNumber = function(test) {

      var bits = QRUtil.getBCHTypeNumber(_typeNumber);

      for (var i = 0; i < 18; i += 1) {
        var mod = (!test && ( (bits >> i) & 1) == 1);
        _modules[Math.floor(i / 3)][i % 3 + _moduleCount - 8 - 3] = mod;
      }

      for (var i = 0; i < 18; i += 1) {
        var mod = (!test && ( (bits >> i) & 1) == 1);
        _modules[i % 3 + _moduleCount - 8 - 3][Math.floor(i / 3)] = mod;
      }
    };

    var setupTypeInfo = function(test, maskPattern) {

      var data = (_errorCorrectionLevel << 3) | maskPattern;
      var bits = QRUtil.getBCHTypeInfo(data);

      // vertical
      for (var i = 0; i < 15; i += 1) {

        var mod = (!test && ( (bits >> i) & 1) == 1);

        if (i < 6) {
          _modules[i][8] = mod;
        } else if (i < 8) {
          _modules[i + 1][8] = mod;
        } else {
          _modules[_moduleCount - 15 + i][8] = mod;
        }
      }

      // horizontal
      for (var i = 0; i < 15; i += 1) {

        var mod = (!test && ( (bits >> i) & 1) == 1);

        if (i < 8) {
          _modules[8][_moduleCount - i - 1] = mod;
        } else if (i < 9) {
          _modules[8][15 - i - 1 + 1] = mod;
        } else {
          _modules[8][15 - i - 1] = mod;
        }
      }

      // fixed module
      _modules[_moduleCount - 8][8] = (!test);
    };

    var mapData = function(data, maskPattern) {

      var inc = -1;
      var row = _moduleCount - 1;
      var bitIndex = 7;
      var byteIndex = 0;
      var maskFunc = QRUtil.getMaskFunction(maskPattern);

      for (var col = _moduleCount - 1; col > 0; col -= 2) {

        if (col == 6) col -= 1;

        while (true) {

          for (var c = 0; c < 2; c += 1) {

            if (_modules[row][col - c] == null) {

              var dark = false;

              if (byteIndex < data.length) {
                dark = ( ( (data[byteIndex] >>> bitIndex) & 1) == 1);
              }

              var mask = maskFunc(row, col - c);

              if (mask) {
                dark = !dark;
              }

              _modules[row][col - c] = dark;
              bitIndex -= 1;

              if (bitIndex == -1) {
                byteIndex += 1;
                bitIndex = 7;
              }
            }
          }

          row += inc;

          if (row < 0 || _moduleCount <= row) {
            row -= inc;
            inc = -inc;
            break;
          }
        }
      }
    };

    var createBytes = function(buffer, rsBlocks) {

      var offset = 0;

      var maxDcCount = 0;
      var maxEcCount = 0;

      var dcdata = new Array(rsBlocks.length);
      var ecdata = new Array(rsBlocks.length);

      for (var r = 0; r < rsBlocks.length; r += 1) {

        var dcCount = rsBlocks[r].dataCount;
        var ecCount = rsBlocks[r].totalCount - dcCount;

        maxDcCount = Math.max(maxDcCount, dcCount);
        maxEcCount = Math.max(maxEcCount, ecCount);

        dcdata[r] = new Array(dcCount);

        for (var i = 0; i < dcdata[r].length; i += 1) {
          dcdata[r][i] = 0xff & buffer.getBuffer()[i + offset];
        }
        offset += dcCount;

        var rsPoly = QRUtil.getErrorCorrectPolynomial(ecCount);
        var rawPoly = qrPolynomial(dcdata[r], rsPoly.getLength() - 1);

        var modPoly = rawPoly.mod(rsPoly);
        ecdata[r] = new Array(rsPoly.getLength() - 1);
        for (var i = 0; i < ecdata[r].length; i += 1) {
          var modIndex = i + modPoly.getLength() - ecdata[r].length;
          ecdata[r][i] = (modIndex >= 0)? modPoly.getAt(modIndex) : 0;
        }
      }

      var totalCodeCount = 0;
      for (var i = 0; i < rsBlocks.length; i += 1) {
        totalCodeCount += rsBlocks[i].totalCount;
      }

      var data = new Array(totalCodeCount);
      var index = 0;

      for (var i = 0; i < maxDcCount; i += 1) {
        for (var r = 0; r < rsBlocks.length; r += 1) {
          if (i < dcdata[r].length) {
            data[index] = dcdata[r][i];
            index += 1;
          }
        }
      }

      for (var i = 0; i < maxEcCount; i += 1) {
        for (var r = 0; r < rsBlocks.length; r += 1) {
          if (i < ecdata[r].length) {
            data[index] = ecdata[r][i];
            index += 1;
          }
        }
      }

      return data;
    };

    var createData = function(typeNumber, errorCorrectionLevel, dataList) {

      var rsBlocks = QRRSBlock.getRSBlocks(typeNumber, errorCorrectionLevel);

      var buffer = qrBitBuffer();

      for (var i = 0; i < dataList.length; i += 1) {
        var data = dataList[i];
        buffer.put(data.getMode(), 4);
        buffer.put(data.getLength(), QRUtil.getLengthInBits(data.getMode(), typeNumber) );
        data.write(buffer);
      }

      // calc num max data.
      var totalDataCount = 0;
      for (var i = 0; i < rsBlocks.length; i += 1) {
        totalDataCount += rsBlocks[i].dataCount;
      }

      if (buffer.getLengthInBits() > totalDataCount * 8) {
        throw 'code length overflow. ('
          + buffer.getLengthInBits()
          + '>'
          + totalDataCount * 8
          + ')';
      }

      // end code
      if (buffer.getLengthInBits() + 4 <= totalDataCount * 8) {
        buffer.put(0, 4);
      }

      // padding
      while (buffer.getLengthInBits() % 8 != 0) {
        buffer.putBit(false);
      }

      // padding
      while (true) {

        if (buffer.getLengthInBits() >= totalDataCount * 8) {
          break;
        }
        buffer.put(PAD0, 8);

        if (buffer.getLengthInBits() >= totalDataCount * 8) {
          break;
        }
        buffer.put(PAD1, 8);
      }

      return createBytes(buffer, rsBlocks);
    };

    _this.addData = function(data, mode) {

      mode = mode || 'Byte';

      var newData = null;

      switch(mode) {
      case 'Numeric' :
        newData = qrNumber(data);
        break;
      case 'Alphanumeric' :
        newData = qrAlphaNum(data);
        break;
      case 'Byte' :
        newData = qr8BitByte(data);
        break;
      case 'Kanji' :
        newData = qrKanji(data);
        break;
      default :
        throw 'mode:' + mode;
      }

      _dataList.push(newData);
      _dataCache = null;
    };

    _this.isDark = function(row, col) {
      if (row < 0 || _moduleCount <= row || col < 0 || _moduleCount <= col) {
        throw row + ',' + col;
      }
      return _modules[row][col];
    };

    _this.getModuleCount = function() {
      return _moduleCount;
    };

    _this.make = function() {
      if (_typeNumber < 1) {
        var typeNumber = 1;

        for (; typeNumber < 40; typeNumber++) {
          var rsBlocks = QRRSBlock.getRSBlocks(typeNumber, _errorCorrectionLevel);
          var buffer = qrBitBuffer();

          for (var i = 0; i < _dataList.length; i++) {
            var data = _dataList[i];
            buffer.put(data.getMode(), 4);
            buffer.put(data.getLength(), QRUtil.getLengthInBits(data.getMode(), typeNumber) );
            data.write(buffer);
          }

          var totalDataCount = 0;
          for (var i = 0; i < rsBlocks.length; i++) {
            totalDataCount += rsBlocks[i].dataCount;
          }

          if (buffer.getLengthInBits() <= totalDataCount * 8) {
            break;
          }
        }

        _typeNumber = typeNumber;
      }

      makeImpl(false, getBestMaskPattern() );
    };

    _this.createTableTag = function(cellSize, margin) {

      cellSize = cellSize || 2;
      margin = (typeof margin == 'undefined')? cellSize * 4 : margin;

      var qrHtml = '';

      qrHtml += '<table style="';
      qrHtml += ' border-width: 0px; border-style: none;';
      qrHtml += ' border-collapse: collapse;';
      qrHtml += ' padding: 0px; margin: ' + margin + 'px;';
      qrHtml += '">';
      qrHtml += '<tbody>';

      for (var r = 0; r < _this.getModuleCount(); r += 1) {

        qrHtml += '<tr>';

        for (var c = 0; c < _this.getModuleCount(); c += 1) {
          qrHtml += '<td style="';
          qrHtml += ' border-width: 0px; border-style: none;';
          qrHtml += ' border-collapse: collapse;';
          qrHtml += ' padding: 0px; margin: 0px;';
          qrHtml += ' width: ' + cellSize + 'px;';
          qrHtml += ' height: ' + cellSize + 'px;';
          qrHtml += ' background-color: ';
          qrHtml += _this.isDark(r, c)? '#000000' : '#ffffff';
          qrHtml += ';';
          qrHtml += '"/>';
        }

        qrHtml += '</tr>';
      }

      qrHtml += '</tbody>';
      qrHtml += '</table>';

      return qrHtml;
    };

    _this.createSvgTag = function(cellSize, margin, alt, title) {

      var opts = {};
      if (typeof arguments[0] == 'object') {
        // Called by options.
        opts = arguments[0];
        // overwrite cellSize and margin.
        cellSize = opts.cellSize;
        margin = opts.margin;
        alt = opts.alt;
        title = opts.title;
      }

      cellSize = cellSize || 2;
      margin = (typeof margin == 'undefined')? cellSize * 4 : margin;

      // Compose alt property surrogate
      alt = (typeof alt === 'string') ? {text: alt} : alt || {};
      alt.text = alt.text || null;
      alt.id = (alt.text) ? alt.id || 'qrcode-description' : null;

      // Compose title property surrogate
      title = (typeof title === 'string') ? {text: title} : title || {};
      title.text = title.text || null;
      title.id = (title.text) ? title.id || 'qrcode-title' : null;

      var size = _this.getModuleCount() * cellSize + margin * 2;
      var c, mc, r, mr, qrSvg='', rect;

      rect = 'l' + cellSize + ',0 0,' + cellSize +
        ' -' + cellSize + ',0 0,-' + cellSize + 'z ';

      qrSvg += '<svg version="1.1" xmlns="http://www.w3.org/2000/svg"';
      qrSvg += !opts.scalable ? ' width="' + size + 'px" height="' + size + 'px"' : '';
      qrSvg += ' viewBox="0 0 ' + size + ' ' + size + '" ';
      qrSvg += ' preserveAspectRatio="xMinYMin meet"';
      qrSvg += (title.text || alt.text) ? ' role="img" aria-labelledby="' +
          escapeXml([title.id, alt.id].join(' ').trim() ) + '"' : '';
      qrSvg += '>';
      qrSvg += (title.text) ? '<title id="' + escapeXml(title.id) + '">' +
          escapeXml(title.text) + '</title>' : '';
      qrSvg += (alt.text) ? '<description id="' + escapeXml(alt.id) + '">' +
          escapeXml(alt.text) + '</description>' : '';
      qrSvg += '<rect width="100%" height="100%" fill="white" cx="0" cy="0"/>';
      qrSvg += '<path d="';

      for (r = 0; r < _this.getModuleCount(); r += 1) {
        mr = r * cellSize + margin;
        for (c = 0; c < _this.getModuleCount(); c += 1) {
          if (_this.isDark(r, c) ) {
            mc = c*cellSize+margin;
            qrSvg += 'M' + mc + ',' + mr + rect;
          }
        }
      }

      qrSvg += '" stroke="transparent" fill="black"/>';
      qrSvg += '</svg>';

      return qrSvg;
    };

    _this.createDataURL = function(cellSize, margin) {

      cellSize = cellSize || 2;
      margin = (typeof margin == 'undefined')? cellSize * 4 : margin;

      var size = _this.getModuleCount() * cellSize + margin * 2;
      var min = margin;
      var max = size - margin;

      return createDataURL(size, size, function(x, y) {
        if (min <= x && x < max && min <= y && y < max) {
          var c = Math.floor( (x - min) / cellSize);
          var r = Math.floor( (y - min) / cellSize);
          return _this.isDark(r, c)? 0 : 1;
        } else {
          return 1;
        }
      } );
    };

    _this.createImgTag = function(cellSize, margin, alt) {

      cellSize = cellSize || 2;
      margin = (typeof margin == 'undefined')? cellSize * 4 : margin;

      var size = _this.getModuleCount() * cellSize + margin * 2;

      var img = '';
      img += '<img';
      img += '\u0020src="';
      img += _this.createDataURL(cellSize, margin);
      img += '"';
      img += '\u0020width="';
      img += size;
      img += '"';
      img += '\u0020height="';
      img += size;
      img += '"';
      if (alt) {
        img += '\u0020alt="';
        img += escapeXml(alt);
        img += '"';
      }
      img += '/>';

      return img;
    };

    var escapeXml = function(s) {
      var escaped = '';
      for (var i = 0; i < s.length; i += 1) {
        var c = s.charAt(i);
        switch(c) {
        case '<': escaped += '&lt;'; break;
        case '>': escaped += '&gt;'; break;
        case '&': escaped += '&amp;'; break;
        case '"': escaped += '&quot;'; break;
        default : escaped += c; break;
        }
      }
      return escaped;
    };

    var _createHalfASCII = function(margin) {
      var cellSize = 1;
      margin = (typeof margin == 'undefined')? cellSize * 2 : margin;

      var size = _this.getModuleCount() * cellSize + margin * 2;
      var min = margin;
      var max = size - margin;

      var y, x, r1, r2, p;

      var blocks = {
        '██': '█',
        '█ ': '▀',
        ' █': '▄',
        '  ': ' '
      };

      var blocksLastLineNoMargin = {
        '██': '▀',
        '█ ': '▀',
        ' █': ' ',
        '  ': ' '
      };

      var ascii = '';
      for (y = 0; y < size; y += 2) {
        r1 = Math.floor((y - min) / cellSize);
        r2 = Math.floor((y + 1 - min) / cellSize);
        for (x = 0; x < size; x += 1) {
          p = '█';

          if (min <= x && x < max && min <= y && y < max && _this.isDark(r1, Math.floor((x - min) / cellSize))) {
            p = ' ';
          }

          if (min <= x && x < max && min <= y+1 && y+1 < max && _this.isDark(r2, Math.floor((x - min) / cellSize))) {
            p += ' ';
          }
          else {
            p += '█';
          }

          // Output 2 characters per pixel, to create full square. 1 character per pixels gives only half width of square.
          ascii += (margin < 1 && y+1 >= max) ? blocksLastLineNoMargin[p] : blocks[p];
        }

        ascii += '\n';
      }

      if (size % 2 && margin > 0) {
        return ascii.substring(0, ascii.length - size - 1) + Array(size+1).join('▀');
      }

      return ascii.substring(0, ascii.length-1);
    };

    _this.createASCII = function(cellSize, margin) {
      cellSize = cellSize || 1;

      if (cellSize < 2) {
        return _createHalfASCII(margin);
      }

      cellSize -= 1;
      margin = (typeof margin == 'undefined')? cellSize * 2 : margin;

      var size = _this.getModuleCount() * cellSize + margin * 2;
      var min = margin;
      var max = size - margin;

      var y, x, r, p;

      var white = Array(cellSize+1).join('██');
      var black = Array(cellSize+1).join('  ');

      var ascii = '';
      var line = '';
      for (y = 0; y < size; y += 1) {
        r = Math.floor( (y - min) / cellSize);
        line = '';
        for (x = 0; x < size; x += 1) {
          p = 1;

          if (min <= x && x < max && min <= y && y < max && _this.isDark(r, Math.floor((x - min) / cellSize))) {
            p = 0;
          }

          // Output 2 characters per pixel, to create full square. 1 character per pixels gives only half width of square.
          line += p ? white : black;
        }

        for (r = 0; r < cellSize; r += 1) {
          ascii += line + '\n';
        }
      }

      return ascii.substring(0, ascii.length-1);
    };

    _this.renderTo2dContext = function(context, cellSize) {
      cellSize = cellSize || 2;
      var length = _this.getModuleCount();
      for (var row = 0; row < length; row++) {
        for (var col = 0; col < length; col++) {
          context.fillStyle = _this.isDark(row, col) ? 'black' : 'white';
          context.fillRect(col * cellSize, row * cellSize, cellSize, cellSize);
        }
      }
    }

    return _this;
  };

  //---------------------------------------------------------------------
  // qrcode.stringToBytes
  //---------------------------------------------------------------------

  qrcode.stringToBytesFuncs = {
    'default' : function(s) {
      var bytes = [];
      for (var i = 0; i < s.length; i += 1) {
        var c = s.charCodeAt(i);
        bytes.push(c & 0xff);
      }
      return bytes;
    }
  };

  qrcode.stringToBytes = qrcode.stringToBytesFuncs['default'];

  //---------------------------------------------------------------------
  // qrcode.createStringToBytes
  //---------------------------------------------------------------------

  /**
   * @param unicodeData base64 string of byte array.
   * [16bit Unicode],[16bit Bytes], ...
   * @param numChars
   */
  qrcode.createStringToBytes = function(unicodeData, numChars) {

    // create conversion map.

    var unicodeMap = function() {

      var bin = base64DecodeInputStream(unicodeData);
      var read = function() {
        var b = bin.read();
        if (b == -1) throw 'eof';
        return b;
      };

      var count = 0;
      var unicodeMap = {};
      while (true) {
        var b0 = bin.read();
        if (b0 == -1) break;
        var b1 = read();
        var b2 = read();
        var b3 = read();
        var k = String.fromCharCode( (b0 << 8) | b1);
        var v = (b2 << 8) | b3;
        unicodeMap[k] = v;
        count += 1;
      }
      if (count != numChars) {
        throw count + ' != ' + numChars;
      }

      return unicodeMap;
    }();

    var unknownChar = '?'.charCodeAt(0);

    return function(s) {
      var bytes = [];
      for (var i = 0; i < s.length; i += 1) {
        var c = s.charCodeAt(i);
        if (c < 128) {
          bytes.push(c);
        } else {
          var b = unicodeMap[s.charAt(i)];
          if (typeof b == 'number') {
            if ( (b & 0xff) == b) {
              // 1byte
              bytes.push(b);
            } else {
              // 2bytes
              bytes.push(b >>> 8);
              bytes.push(b & 0xff);
            }
          } else {
            bytes.push(unknownChar);
          }
        }
      }
      return bytes;
    };
  };

  //---------------------------------------------------------------------
  // QRMode
  //---------------------------------------------------------------------

  var QRMode = {
    MODE_NUMBER :    1 << 0,
    MODE_ALPHA_NUM : 1 << 1,
    MODE_8BIT_BYTE : 1 << 2,
    MODE_KANJI :     1 << 3
  };

  //---------------------------------------------------------------------
  // QRErrorCorrectionLevel
  //---------------------------------------------------------------------

  var QRErrorCorrectionLevel = {
    L : 1,
    M : 0,
    Q : 3,
    H : 2
  };

  //---------------------------------------------------------------------
  // QRMaskPattern
  //---------------------------------------------------------------------

  var QRMaskPattern = {
    PATTERN000 : 0,
    PATTERN001 : 1,
    PATTERN010 : 2,
    PATTERN011 : 3,
    PATTERN100 : 4,
    PATTERN101 : 5,
    PATTERN110 : 6,
    PATTERN111 : 7
  };

  //---------------------------------------------------------------------
  // QRUtil
  //---------------------------------------------------------------------

  var QRUtil = function() {

    var PATTERN_POSITION_TABLE = [
      [],
      [6, 18],
      [6, 22],
      [6, 26],
      [6, 30],
      [6, 34],
      [6, 22, 38],
      [6, 24, 42],
      [6, 26, 46],
      [6, 28, 50],
      [6, 30, 54],
      [6, 32, 58],
      [6, 34, 62],
      [6, 26, 46, 66],
      [6, 26, 48, 70],
      [6, 26, 50, 74],
      [6, 30, 54, 78],
      [6, 30, 56, 82],
      [6, 30, 58, 86],
      [6, 34, 62, 90],
      [6, 28, 50, 72, 94],
      [6, 26, 50, 74, 98],
      [6, 30, 54, 78, 102],
      [6, 28, 54, 80, 106],
      [6, 32, 58, 84, 110],
      [6, 30, 58, 86, 114],
      [6, 34, 62, 90, 118],
      [6, 26, 50, 74, 98, 122],
      [6, 30, 54, 78, 102, 126],
      [6, 26, 52, 78, 104, 130],
      [6, 30, 56, 82, 108, 134],
      [6, 34, 60, 86, 112, 138],
      [6, 30, 58, 86, 114, 142],
      [6, 34, 62, 90, 118, 146],
      [6, 30, 54, 78, 102, 126, 150],
      [6, 24, 50, 76, 102, 128, 154],
      [6, 28, 54, 80, 106, 132, 158],
      [6, 32, 58, 84, 110, 136, 162],
      [6, 26, 54, 82, 110, 138, 166],
      [6, 30, 58, 86, 114, 142, 170]
    ];
    var G15 = (1 << 10) | (1 << 8) | (1 << 5) | (1 << 4) | (1 << 2) | (1 << 1) | (1 << 0);
    var G18 = (1 << 12) | (1 << 11) | (1 << 10) | (1 << 9) | (1 << 8) | (1 << 5) | (1 << 2) | (1 << 0);
    var G15_MASK = (1 << 14) | (1 << 12) | (1 << 10) | (1 << 4) | (1 << 1);

    var _this = {};

    var getBCHDigit = function(data) {
      var digit = 0;
      while (data != 0) {
        digit += 1;
        data >>>= 1;
      }
      return digit;
    };

    _this.getBCHTypeInfo = function(data) {
      var d = data << 10;
      while (getBCHDigit(d) - getBCHDigit(G15) >= 0) {
        d ^= (G15 << (getBCHDigit(d) - getBCHDigit(G15) ) );
      }
      return ( (data << 10) | d) ^ G15_MASK;
    };

    _this.getBCHTypeNumber = function(data) {
      var d = data << 12;
      while (getBCHDigit(d) - getBCHDigit(G18) >= 0) {
        d ^= (G18 << (getBCHDigit(d) - getBCHDigit(G18) ) );
      }
      return (data << 12) | d;
    };

    _this.getPatternPosition = function(typeNumber) {
      return PATTERN_POSITION_TABLE[typeNumber - 1];
    };

    _this.getMaskFunction = function(maskPattern) {

      switch (maskPattern) {

      case QRMaskPattern.PATTERN000 :
        return function(i, j) { return (i + j) % 2 == 0; };
      case QRMaskPattern.PATTERN001 :
        return function(i, j) { return i % 2 == 0; };
      case QRMaskPattern.PATTERN010 :
        return function(i, j) { return j % 3 == 0; };
      case QRMaskPattern.PATTERN011 :
        return function(i, j) { return (i + j) % 3 == 0; };
      case QRMaskPattern.PATTERN100 :
        return function(i, j) { return (Math.floor(i / 2) + Math.floor(j / 3) ) % 2 == 0; };
      case QRMaskPattern.PATTERN101 :
        return function(i, j) { return (i * j) % 2 + (i * j) % 3 == 0; };
      case QRMaskPattern.PATTERN110 :
        return function(i, j) { return ( (i * j) % 2 + (i * j) % 3) % 2 == 0; };
      case QRMaskPattern.PATTERN111 :
        return function(i, j) { return ( (i * j) % 3 + (i + j) % 2) % 2 == 0; };

      default :
        throw 'bad maskPattern:' + maskPattern;
      }
    };

    _this.getErrorCorrectPolynomial = function(errorCorrectLength) {
      var a = qrPolynomial([1], 0);
      for (var i = 0; i < errorCorrectLength; i += 1) {
        a = a.multiply(qrPolynomial([1, QRMath.gexp(i)], 0) );
      }
      return a;
    };

    _this.getLengthInBits = function(mode, type) {

      if (1 <= type && type < 10) {

        // 1 - 9

        switch(mode) {
        case QRMode.MODE_NUMBER    : return 10;
        case QRMode.MODE_ALPHA_NUM : return 9;
        case QRMode.MODE_8BIT_BYTE : return 8;
        case QRMode.MODE_KANJI     : return 8;
        default :
          throw 'mode:' + mode;
        }

      } else if (type < 27) {

        // 10 - 26

        switch(mode) {
        case QRMode.MODE_NUMBER    : return 12;
        case QRMode.MODE_ALPHA_NUM : return 11;
        case QRMode.MODE_8BIT_BYTE : return 16;
        case QRMode.MODE_KANJI     : return 10;
        default :
          throw 'mode:' + mode;
        }

      } else if (type < 41) {

        // 27 - 40

        switch(mode) {
        case QRMode.MODE_NUMBER    : return 14;
        case QRMode.MODE_ALPHA_NUM : return 13;
        case QRMode.MODE_8BIT_BYTE : return 16;
        case QRMode.MODE_KANJI     : return 12;
        default :
          throw 'mode:' + mode;
        }

      } else {
        throw 'type:' + type;
      }
    };

    _this.getLostPoint = function(qrcode) {

      var moduleCount = qrcode.getModuleCount();

      var lostPoint = 0;

      // LEVEL1

      for (var row = 0; row < moduleCount; row += 1) {
        for (var col = 0; col < moduleCount; col += 1) {

          var sameCount = 0;
          var dark = qrcode.isDark(row, col);

          for (var r = -1; r <= 1; r += 1) {

            if (row + r < 0 || moduleCount <= row + r) {
              continue;
            }

            for (var c = -1; c <= 1; c += 1) {

              if (col + c < 0 || moduleCount <= col + c) {
                continue;
              }

              if (r == 0 && c == 0) {
                continue;
              }

              if (dark == qrcode.isDark(row + r, col + c) ) {
                sameCount += 1;
              }
            }
          }

          if (sameCount > 5) {
            lostPoint += (3 + sameCount - 5);
          }
        }
      };

      // LEVEL2

      for (var row = 0; row < moduleCount - 1; row += 1) {
        for (var col = 0; col < moduleCount - 1; col += 1) {
          var count = 0;
          if (qrcode.isDark(row, col) ) count += 1;
          if (qrcode.isDark(row + 1, col) ) count += 1;
          if (qrcode.isDark(row, col + 1) ) count += 1;
          if (qrcode.isDark(row + 1, col + 1) ) count += 1;
          if (count == 0 || count == 4) {
            lostPoint += 3;
          }
        }
      }

      // LEVEL3

      for (var row = 0; row < moduleCount; row += 1) {
        for (var col = 0; col < moduleCount - 6; col += 1) {
          if (qrcode.isDark(row, col)
              && !qrcode.isDark(row, col + 1)
              &&  qrcode.isDark(row, col + 2)
              &&  qrcode.isDark(row, col + 3)
              &&  qrcode.isDark(row, col + 4)
              && !qrcode.isDark(row, col + 5)
              &&  qrcode.isDark(row, col + 6) ) {
            lostPoint += 40;
          }
        }
      }

      for (var col = 0; col < moduleCount; col += 1) {
        for (var row = 0; row < moduleCount - 6; row += 1) {
          if (qrcode.isDark(row, col)
              && !qrcode.isDark(row + 1, col)
              &&  qrcode.isDark(row + 2, col)
              &&  qrcode.isDark(row + 3, col)
              &&  qrcode.isDark(row + 4, col)
              && !qrcode.isDark(row + 5, col)
              &&  qrcode.isDark(row + 6, col) ) {
            lostPoint += 40;
          }
        }
      }

      // LEVEL4

      var darkCount = 0;

      for (var col = 0; col < moduleCount; col += 1) {
        for (var row = 0; row < moduleCount; row += 1) {
          if (qrcode.isDark(row, col) ) {
            darkCount += 1;
          }
        }
      }

      var ratio = Math.abs(100 * darkCount / moduleCount / moduleCount - 50) / 5;
      lostPoint += ratio * 10;

      return lostPoint;
    };

    return _this;
  }();

  //---------------------------------------------------------------------
  // QRMath
  //---------------------------------------------------------------------

  var QRMath = function() {

    var EXP_TABLE = new Array(256);
    var LOG_TABLE = new Array(256);

    // initialize tables
    for (var i = 0; i < 8; i += 1) {
      EXP_TABLE[i] = 1 << i;
    }
    for (var i = 8; i < 256; i += 1) {
      EXP_TABLE[i] = EXP_TABLE[i - 4]
        ^ EXP_TABLE[i - 5]
        ^ EXP_TABLE[i - 6]
        ^ EXP_TABLE[i - 8];
    }
    for (var i = 0; i < 255; i += 1) {
      LOG_TABLE[EXP_TABLE[i] ] = i;
    }

    var _this = {};

    _this.glog = function(n) {

      if (n < 1) {
        throw 'glog(' + n + ')';
      }

      return LOG_TABLE[n];
    };

    _this.gexp = function(n) {

      while (n < 0) {
        n += 255;
      }

      while (n >= 256) {
        n -= 255;
      }

      return EXP_TABLE[n];
    };

    return _this;
  }();

  //---------------------------------------------------------------------
  // qrPolynomial
  //---------------------------------------------------------------------

  function qrPolynomial(num, shift) {

    if (typeof num.length == 'undefined') {
      throw num.length + '/' + shift;
    }

    var _num = function() {
      var offset = 0;
      while (offset < num.length && num[offset] == 0) {
        offset += 1;
      }
      var _num = new Array(num.length - offset + shift);
      for (var i = 0; i < num.length - offset; i += 1) {
        _num[i] = num[i + offset];
      }
      return _num;
    }();

    var _this = {};

    _this.getAt = function(index) {
      return _num[index];
    };

    _this.getLength = function() {
      return _num.length;
    };

    _this.multiply = function(e) {

      var num = new Array(_this.getLength() + e.getLength() - 1);

      for (var i = 0; i < _this.getLength(); i += 1) {
        for (var j = 0; j < e.getLength(); j += 1) {
          num[i + j] ^= QRMath.gexp(QRMath.glog(_this.getAt(i) ) + QRMath.glog(e.getAt(j) ) );
        }
      }

      return qrPolynomial(num, 0);
    };

    _this.mod = function(e) {

      if (_this.getLength() - e.getLength() < 0) {
        return _this;
      }

      var ratio = QRMath.glog(_this.getAt(0) ) - QRMath.glog(e.getAt(0) );

      var num = new Array(_this.getLength() );
      for (var i = 0; i < _this.getLength(); i += 1) {
        num[i] = _this.getAt(i);
      }

      for (var i = 0; i < e.getLength(); i += 1) {
        num[i] ^= QRMath.gexp(QRMath.glog(e.getAt(i) ) + ratio);
      }

      // recursive call
      return qrPolynomial(num, 0).mod(e);
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // QRRSBlock
  //---------------------------------------------------------------------

  var QRRSBlock = function() {

    var RS_BLOCK_TABLE = [

      // L
      // M
      // Q
      // H

      // 1
      [1, 26, 19],
      [1, 26, 16],
      [1, 26, 13],
      [1, 26, 9],

      // 2
      [1, 44, 34],
      [1, 44, 28],
      [1, 44, 22],
      [1, 44, 16],

      // 3
      [1, 70, 55],
      [1, 70, 44],
      [2, 35, 17],
      [2, 35, 13],

      // 4
      [1, 100, 80],
      [2, 50, 32],
      [2, 50, 24],
      [4, 25, 9],

      // 5
      [1, 134, 108],
      [2, 67, 43],
      [2, 33, 15, 2, 34, 16],
      [2, 33, 11, 2, 34, 12],

      // 6
      [2, 86, 68],
      [4, 43, 27],
      [4, 43, 19],
      [4, 43, 15],

      // 7
      [2, 98, 78],
      [4, 49, 31],
      [2, 32, 14, 4, 33, 15],
      [4, 39, 13, 1, 40, 14],

      // 8
      [2, 121, 97],
      [2, 60, 38, 2, 61, 39],
      [4, 40, 18, 2, 41, 19],
      [4, 40, 14, 2, 41, 15],

      // 9
      [2, 146, 116],
      [3, 58, 36, 2, 59, 37],
      [4, 36, 16, 4, 37, 17],
      [4, 36, 12, 4, 37, 13],

      // 10
      [2, 86, 68, 2, 87, 69],
      [4, 69, 43, 1, 70, 44],
      [6, 43, 19, 2, 44, 20],
      [6, 43, 15, 2, 44, 16],

      // 11
      [4, 101, 81],
      [1, 80, 50, 4, 81, 51],
      [4, 50, 22, 4, 51, 23],
      [3, 36, 12, 8, 37, 13],

      // 12
      [2, 116, 92, 2, 117, 93],
      [6, 58, 36, 2, 59, 37],
      [4, 46, 20, 6, 47, 21],
      [7, 42, 14, 4, 43, 15],

      // 13
      [4, 133, 107],
      [8, 59, 37, 1, 60, 38],
      [8, 44, 20, 4, 45, 21],
      [12, 33, 11, 4, 34, 12],

      // 14
      [3, 145, 115, 1, 146, 116],
      [4, 64, 40, 5, 65, 41],
      [11, 36, 16, 5, 37, 17],
      [11, 36, 12, 5, 37, 13],

      // 15
      [5, 109, 87, 1, 110, 88],
      [5, 65, 41, 5, 66, 42],
      [5, 54, 24, 7, 55, 25],
      [11, 36, 12, 7, 37, 13],

      // 16
      [5, 122, 98, 1, 123, 99],
      [7, 73, 45, 3, 74, 46],
      [15, 43, 19, 2, 44, 20],
      [3, 45, 15, 13, 46, 16],

      // 17
      [1, 135, 107, 5, 136, 108],
      [10, 74, 46, 1, 75, 47],
      [1, 50, 22, 15, 51, 23],
      [2, 42, 14, 17, 43, 15],

      // 18
      [5, 150, 120, 1, 151, 121],
      [9, 69, 43, 4, 70, 44],
      [17, 50, 22, 1, 51, 23],
      [2, 42, 14, 19, 43, 15],

      // 19
      [3, 141, 113, 4, 142, 114],
      [3, 70, 44, 11, 71, 45],
      [17, 47, 21, 4, 48, 22],
      [9, 39, 13, 16, 40, 14],

      // 20
      [3, 135, 107, 5, 136, 108],
      [3, 67, 41, 13, 68, 42],
      [15, 54, 24, 5, 55, 25],
      [15, 43, 15, 10, 44, 16],

      // 21
      [4, 144, 116, 4, 145, 117],
      [17, 68, 42],
      [17, 50, 22, 6, 51, 23],
      [19, 46, 16, 6, 47, 17],

      // 22
      [2, 139, 111, 7, 140, 112],
      [17, 74, 46],
      [7, 54, 24, 16, 55, 25],
      [34, 37, 13],

      // 23
      [4, 151, 121, 5, 152, 122],
      [4, 75, 47, 14, 76, 48],
      [11, 54, 24, 14, 55, 25],
      [16, 45, 15, 14, 46, 16],

      // 24
      [6, 147, 117, 4, 148, 118],
      [6, 73, 45, 14, 74, 46],
      [11, 54, 24, 16, 55, 25],
      [30, 46, 16, 2, 47, 17],

      // 25
      [8, 132, 106, 4, 133, 107],
      [8, 75, 47, 13, 76, 48],
      [7, 54, 24, 22, 55, 25],
      [22, 45, 15, 13, 46, 16],

      // 26
      [10, 142, 114, 2, 143, 115],
      [19, 74, 46, 4, 75, 47],
      [28, 50, 22, 6, 51, 23],
      [33, 46, 16, 4, 47, 17],

      // 27
      [8, 152, 122, 4, 153, 123],
      [22, 73, 45, 3, 74, 46],
      [8, 53, 23, 26, 54, 24],
      [12, 45, 15, 28, 46, 16],

      // 28
      [3, 147, 117, 10, 148, 118],
      [3, 73, 45, 23, 74, 46],
      [4, 54, 24, 31, 55, 25],
      [11, 45, 15, 31, 46, 16],

      // 29
      [7, 146, 116, 7, 147, 117],
      [21, 73, 45, 7, 74, 46],
      [1, 53, 23, 37, 54, 24],
      [19, 45, 15, 26, 46, 16],

      // 30
      [5, 145, 115, 10, 146, 116],
      [19, 75, 47, 10, 76, 48],
      [15, 54, 24, 25, 55, 25],
      [23, 45, 15, 25, 46, 16],

      // 31
      [13, 145, 115, 3, 146, 116],
      [2, 74, 46, 29, 75, 47],
      [42, 54, 24, 1, 55, 25],
      [23, 45, 15, 28, 46, 16],

      // 32
      [17, 145, 115],
      [10, 74, 46, 23, 75, 47],
      [10, 54, 24, 35, 55, 25],
      [19, 45, 15, 35, 46, 16],

      // 33
      [17, 145, 115, 1, 146, 116],
      [14, 74, 46, 21, 75, 47],
      [29, 54, 24, 19, 55, 25],
      [11, 45, 15, 46, 46, 16],

      // 34
      [13, 145, 115, 6, 146, 116],
      [14, 74, 46, 23, 75, 47],
      [44, 54, 24, 7, 55, 25],
      [59, 46, 16, 1, 47, 17],

      // 35
      [12, 151, 121, 7, 152, 122],
      [12, 75, 47, 26, 76, 48],
      [39, 54, 24, 14, 55, 25],
      [22, 45, 15, 41, 46, 16],

      // 36
      [6, 151, 121, 14, 152, 122],
      [6, 75, 47, 34, 76, 48],
      [46, 54, 24, 10, 55, 25],
      [2, 45, 15, 64, 46, 16],

      // 37
      [17, 152, 122, 4, 153, 123],
      [29, 74, 46, 14, 75, 47],
      [49, 54, 24, 10, 55, 25],
      [24, 45, 15, 46, 46, 16],

      // 38
      [4, 152, 122, 18, 153, 123],
      [13, 74, 46, 32, 75, 47],
      [48, 54, 24, 14, 55, 25],
      [42, 45, 15, 32, 46, 16],

      // 39
      [20, 147, 117, 4, 148, 118],
      [40, 75, 47, 7, 76, 48],
      [43, 54, 24, 22, 55, 25],
      [10, 45, 15, 67, 46, 16],

      // 40
      [19, 148, 118, 6, 149, 119],
      [18, 75, 47, 31, 76, 48],
      [34, 54, 24, 34, 55, 25],
      [20, 45, 15, 61, 46, 16]
    ];

    var qrRSBlock = function(totalCount, dataCount) {
      var _this = {};
      _this.totalCount = totalCount;
      _this.dataCount = dataCount;
      return _this;
    };

    var _this = {};

    var getRsBlockTable = function(typeNumber, errorCorrectionLevel) {

      switch(errorCorrectionLevel) {
      case QRErrorCorrectionLevel.L :
        return RS_BLOCK_TABLE[(typeNumber - 1) * 4 + 0];
      case QRErrorCorrectionLevel.M :
        return RS_BLOCK_TABLE[(typeNumber - 1) * 4 + 1];
      case QRErrorCorrectionLevel.Q :
        return RS_BLOCK_TABLE[(typeNumber - 1) * 4 + 2];
      case QRErrorCorrectionLevel.H :
        return RS_BLOCK_TABLE[(typeNumber - 1) * 4 + 3];
      default :
        return undefined;
      }
    };

    _this.getRSBlocks = function(typeNumber, errorCorrectionLevel) {

      var rsBlock = getRsBlockTable(typeNumber, errorCorrectionLevel);

      if (typeof rsBlock == 'undefined') {
        throw 'bad rs block @ typeNumber:' + typeNumber +
            '/errorCorrectionLevel:' + errorCorrectionLevel;
      }

      var length = rsBlock.length / 3;

      var list = [];

      for (var i = 0; i < length; i += 1) {

        var count = rsBlock[i * 3 + 0];
        var totalCount = rsBlock[i * 3 + 1];
        var dataCount = rsBlock[i * 3 + 2];

        for (var j = 0; j < count; j += 1) {
          list.push(qrRSBlock(totalCount, dataCount) );
        }
      }

      return list;
    };

    return _this;
  }();

  //---------------------------------------------------------------------
  // qrBitBuffer
  //---------------------------------------------------------------------

  var qrBitBuffer = function() {

    var _buffer = [];
    var _length = 0;

    var _this = {};

    _this.getBuffer = function() {
      return _buffer;
    };

    _this.getAt = function(index) {
      var bufIndex = Math.floor(index / 8);
      return ( (_buffer[bufIndex] >>> (7 - index % 8) ) & 1) == 1;
    };

    _this.put = function(num, length) {
      for (var i = 0; i < length; i += 1) {
        _this.putBit( ( (num >>> (length - i - 1) ) & 1) == 1);
      }
    };

    _this.getLengthInBits = function() {
      return _length;
    };

    _this.putBit = function(bit) {

      var bufIndex = Math.floor(_length / 8);
      if (_buffer.length <= bufIndex) {
        _buffer.push(0);
      }

      if (bit) {
        _buffer[bufIndex] |= (0x80 >>> (_length % 8) );
      }

      _length += 1;
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // qrNumber
  //---------------------------------------------------------------------

  var qrNumber = function(data) {

    var _mode = QRMode.MODE_NUMBER;
    var _data = data;

    var _this = {};

    _this.getMode = function() {
      return _mode;
    };

    _this.getLength = function(buffer) {
      return _data.length;
    };

    _this.write = function(buffer) {

      var data = _data;

      var i = 0;

      while (i + 2 < data.length) {
        buffer.put(strToNum(data.substring(i, i + 3) ), 10);
        i += 3;
      }

      if (i < data.length) {
        if (data.length - i == 1) {
          buffer.put(strToNum(data.substring(i, i + 1) ), 4);
        } else if (data.length - i == 2) {
          buffer.put(strToNum(data.substring(i, i + 2) ), 7);
        }
      }
    };

    var strToNum = function(s) {
      var num = 0;
      for (var i = 0; i < s.length; i += 1) {
        num = num * 10 + chatToNum(s.charAt(i) );
      }
      return num;
    };

    var chatToNum = function(c) {
      if ('0' <= c && c <= '9') {
        return c.charCodeAt(0) - '0'.charCodeAt(0);
      }
      throw 'illegal char :' + c;
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // qrAlphaNum
  //---------------------------------------------------------------------

  var qrAlphaNum = function(data) {

    var _mode = QRMode.MODE_ALPHA_NUM;
    var _data = data;

    var _this = {};

    _this.getMode = function() {
      return _mode;
    };

    _this.getLength = function(buffer) {
      return _data.length;
    };

    _this.write = function(buffer) {

      var s = _data;

      var i = 0;

      while (i + 1 < s.length) {
        buffer.put(
          getCode(s.charAt(i) ) * 45 +
          getCode(s.charAt(i + 1) ), 11);
        i += 2;
      }

      if (i < s.length) {
        buffer.put(getCode(s.charAt(i) ), 6);
      }
    };

    var getCode = function(c) {

      if ('0' <= c && c <= '9') {
        return c.charCodeAt(0) - '0'.charCodeAt(0);
      } else if ('A' <= c && c <= 'Z') {
        return c.charCodeAt(0) - 'A'.charCodeAt(0) + 10;
      } else {
        switch (c) {
        case ' ' : return 36;
        case '$' : return 37;
        case '%' : return 38;
        case '*' : return 39;
        case '+' : return 40;
        case '-' : return 41;
        case '.' : return 42;
        case '/' : return 43;
        case ':' : return 44;
        default :
          throw 'illegal char :' + c;
        }
      }
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // qr8BitByte
  //---------------------------------------------------------------------

  var qr8BitByte = function(data) {

    var _mode = QRMode.MODE_8BIT_BYTE;
    var _data = data;
    var _bytes = qrcode.stringToBytes(data);

    var _this = {};

    _this.getMode = function() {
      return _mode;
    };

    _this.getLength = function(buffer) {
      return _bytes.length;
    };

    _this.write = function(buffer) {
      for (var i = 0; i < _bytes.length; i += 1) {
        buffer.put(_bytes[i], 8);
      }
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // qrKanji
  //---------------------------------------------------------------------

  var qrKanji = function(data) {

    var _mode = QRMode.MODE_KANJI;
    var _data = data;

    var stringToBytes = qrcode.stringToBytesFuncs['SJIS'];
    if (!stringToBytes) {
      throw 'sjis not supported.';
    }
    !function(c, code) {
      // self test for sjis support.
      var test = stringToBytes(c);
      if (test.length != 2 || ( (test[0] << 8) | test[1]) != code) {
        throw 'sjis not supported.';
      }
    }('\u53cb', 0x9746);

    var _bytes = stringToBytes(data);

    var _this = {};

    _this.getMode = function() {
      return _mode;
    };

    _this.getLength = function(buffer) {
      return ~~(_bytes.length / 2);
    };

    _this.write = function(buffer) {

      var data = _bytes;

      var i = 0;

      while (i + 1 < data.length) {

        var c = ( (0xff & data[i]) << 8) | (0xff & data[i + 1]);

        if (0x8140 <= c && c <= 0x9FFC) {
          c -= 0x8140;
        } else if (0xE040 <= c && c <= 0xEBBF) {
          c -= 0xC140;
        } else {
          throw 'illegal char at ' + (i + 1) + '/' + c;
        }

        c = ( (c >>> 8) & 0xff) * 0xC0 + (c & 0xff);

        buffer.put(c, 13);

        i += 2;
      }

      if (i < data.length) {
        throw 'illegal char at ' + (i + 1);
      }
    };

    return _this;
  };

  //=====================================================================
  // GIF Support etc.
  //

  //---------------------------------------------------------------------
  // byteArrayOutputStream
  //---------------------------------------------------------------------

  var byteArrayOutputStream = function() {

    var _bytes = [];

    var _this = {};

    _this.writeByte = function(b) {
      _bytes.push(b & 0xff);
    };

    _this.writeShort = function(i) {
      _this.writeByte(i);
      _this.writeByte(i >>> 8);
    };

    _this.writeBytes = function(b, off, len) {
      off = off || 0;
      len = len || b.length;
      for (var i = 0; i < len; i += 1) {
        _this.writeByte(b[i + off]);
      }
    };

    _this.writeString = function(s) {
      for (var i = 0; i < s.length; i += 1) {
        _this.writeByte(s.charCodeAt(i) );
      }
    };

    _this.toByteArray = function() {
      return _bytes;
    };

    _this.toString = function() {
      var s = '';
      s += '[';
      for (var i = 0; i < _bytes.length; i += 1) {
        if (i > 0) {
          s += ',';
        }
        s += _bytes[i];
      }
      s += ']';
      return s;
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // base64EncodeOutputStream
  //---------------------------------------------------------------------

  var base64EncodeOutputStream = function() {

    var _buffer = 0;
    var _buflen = 0;
    var _length = 0;
    var _base64 = '';

    var _this = {};

    var writeEncoded = function(b) {
      _base64 += String.fromCharCode(encode(b & 0x3f) );
    };

    var encode = function(n) {
      if (n < 0) {
        // error.
      } else if (n < 26) {
        return 0x41 + n;
      } else if (n < 52) {
        return 0x61 + (n - 26);
      } else if (n < 62) {
        return 0x30 + (n - 52);
      } else if (n == 62) {
        return 0x2b;
      } else if (n == 63) {
        return 0x2f;
      }
      throw 'n:' + n;
    };

    _this.writeByte = function(n) {

      _buffer = (_buffer << 8) | (n & 0xff);
      _buflen += 8;
      _length += 1;

      while (_buflen >= 6) {
        writeEncoded(_buffer >>> (_buflen - 6) );
        _buflen -= 6;
      }
    };

    _this.flush = function() {

      if (_buflen > 0) {
        writeEncoded(_buffer << (6 - _buflen) );
        _buffer = 0;
        _buflen = 0;
      }

      if (_length % 3 != 0) {
        // padding
        var padlen = 3 - _length % 3;
        for (var i = 0; i < padlen; i += 1) {
          _base64 += '=';
        }
      }
    };

    _this.toString = function() {
      return _base64;
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // base64DecodeInputStream
  //---------------------------------------------------------------------

  var base64DecodeInputStream = function(str) {

    var _str = str;
    var _pos = 0;
    var _buffer = 0;
    var _buflen = 0;

    var _this = {};

    _this.read = function() {

      while (_buflen < 8) {

        if (_pos >= _str.length) {
          if (_buflen == 0) {
            return -1;
          }
          throw 'unexpected end of file./' + _buflen;
        }

        var c = _str.charAt(_pos);
        _pos += 1;

        if (c == '=') {
          _buflen = 0;
          return -1;
        } else if (c.match(/^\s$/) ) {
          // ignore if whitespace.
          continue;
        }

        _buffer = (_buffer << 6) | decode(c.charCodeAt(0) );
        _buflen += 6;
      }

      var n = (_buffer >>> (_buflen - 8) ) & 0xff;
      _buflen -= 8;
      return n;
    };

    var decode = function(c) {
      if (0x41 <= c && c <= 0x5a) {
        return c - 0x41;
      } else if (0x61 <= c && c <= 0x7a) {
        return c - 0x61 + 26;
      } else if (0x30 <= c && c <= 0x39) {
        return c - 0x30 + 52;
      } else if (c == 0x2b) {
        return 62;
      } else if (c == 0x2f) {
        return 63;
      } else {
        throw 'c:' + c;
      }
    };

    return _this;
  };

  //---------------------------------------------------------------------
  // gifImage (B/W)
  //---------------------------------------------------------------------

  var gifImage = function(width, height) {

    var _width = width;
    var _height = height;
    var _data = new Array(width * height);

    var _this = {};

    _this.setPixel = function(x, y, pixel) {
      _data[y * _width + x] = pixel;
    };

    _this.write = function(out) {

      //---------------------------------
      // GIF Signature

      out.writeString('GIF87a');

      //---------------------------------
      // Screen Descriptor

      out.writeShort(_width);
      out.writeShort(_height);

      out.writeByte(0x80); // 2bit
      out.writeByte(0);
      out.writeByte(0);

      //---------------------------------
      // Global Color Map

      // black
      out.writeByte(0x00);
      out.writeByte(0x00);
      out.writeByte(0x00);

      // white
      out.writeByte(0xff);
      out.writeByte(0xff);
      out.writeByte(0xff);

      //---------------------------------
      // Image Descriptor

      out.writeString(',');
      out.writeShort(0);
      out.writeShort(0);
      out.writeShort(_width);
      out.writeShort(_height);
      out.writeByte(0);

      //---------------------------------
      // Local Color Map

      //---------------------------------
      // Raster Data

      var lzwMinCodeSize = 2;
      var raster = getLZWRaster(lzwMinCodeSize);

      out.writeByte(lzwMinCodeSize);

      var offset = 0;

      while (raster.length - offset > 255) {
        out.writeByte(255);
        out.writeBytes(raster, offset, 255);
        offset += 255;
      }

      out.writeByte(raster.length - offset);
      out.writeBytes(raster, offset, raster.length - offset);
      out.writeByte(0x00);

      //---------------------------------
      // GIF Terminator
      out.writeString(';');
    };

    var bitOutputStream = function(out) {

      var _out = out;
      var _bitLength = 0;
      var _bitBuffer = 0;

      var _this = {};

      _this.write = function(data, length) {

        if ( (data >>> length) != 0) {
          throw 'length over';
        }

        while (_bitLength + length >= 8) {
          _out.writeByte(0xff & ( (data << _bitLength) | _bitBuffer) );
          length -= (8 - _bitLength);
          data >>>= (8 - _bitLength);
          _bitBuffer = 0;
          _bitLength = 0;
        }

        _bitBuffer = (data << _bitLength) | _bitBuffer;
        _bitLength = _bitLength + length;
      };

      _this.flush = function() {
        if (_bitLength > 0) {
          _out.writeByte(_bitBuffer);
        }
      };

      return _this;
    };

    var getLZWRaster = function(lzwMinCodeSize) {

      var clearCode = 1 << lzwMinCodeSize;
      var endCode = (1 << lzwMinCodeSize) + 1;
      var bitLength = lzwMinCodeSize + 1;

      // Setup LZWTable
      var table = lzwTable();

      for (var i = 0; i < clearCode; i += 1) {
        table.add(String.fromCharCode(i) );
      }
      table.add(String.fromCharCode(clearCode) );
      table.add(String.fromCharCode(endCode) );

      var byteOut = byteArrayOutputStream();
      var bitOut = bitOutputStream(byteOut);

      // clear code
      bitOut.write(clearCode, bitLength);

      var dataIndex = 0;

      var s = String.fromCharCode(_data[dataIndex]);
      dataIndex += 1;

      while (dataIndex < _data.length) {

        var c = String.fromCharCode(_data[dataIndex]);
        dataIndex += 1;

        if (table.contains(s + c) ) {

          s = s + c;

        } else {

          bitOut.write(table.indexOf(s), bitLength);

          if (table.size() < 0xfff) {

            if (table.size() == (1 << bitLength) ) {
              bitLength += 1;
            }

            table.add(s + c);
          }

          s = c;
        }
      }

      bitOut.write(table.indexOf(s), bitLength);

      // end code
      bitOut.write(endCode, bitLength);

      bitOut.flush();

      return byteOut.toByteArray();
    };

    var lzwTable = function() {

      var _map = {};
      var _size = 0;

      var _this = {};

      _this.add = function(key) {
        if (_this.contains(key) ) {
          throw 'dup key:' + key;
        }
        _map[key] = _size;
        _size += 1;
      };

      _this.size = function() {
        return _size;
      };

      _this.indexOf = function(key) {
        return _map[key];
      };

      _this.contains = function(key) {
        return typeof _map[key] != 'undefined';
      };

      return _this;
    };

    return _this;
  };

  var createDataURL = function(width, height, getPixel) {
    var gif = gifImage(width, height);
    for (var y = 0; y < height; y += 1) {
      for (var x = 0; x < width; x += 1) {
        gif.setPixel(x, y, getPixel(x, y) );
      }
    }

    var b = byteArrayOutputStream();
    gif.write(b);

    var base64 = base64EncodeOutputStream();
    var bytes = b.toByteArray();
    for (var i = 0; i < bytes.length; i += 1) {
      base64.writeByte(bytes[i]);
    }
    base64.flush();

    return 'data:image/gif;base64,' + base64;
  };

  //---------------------------------------------------------------------
  // returns qrcode function.

  return qrcode;
}();

// multibyte support
!function() {

  qrcode.stringToBytesFuncs['UTF-8'] = function(s) {
    // http://stackoverflow.com/questions/18729405/how-to-convert-utf8-string-to-byte-array
    function toUTF8Array(str) {
      var utf8 = [];
      for (var i=0; i < str.length; i++) {
        var charcode = str.charCodeAt(i);
        if (charcode < 0x80) utf8.push(charcode);
        else if (charcode < 0x800) {
          utf8.push(0xc0 | (charcode >> 6),
              0x80 | (charcode & 0x3f));
        }
        else if (charcode < 0xd800 || charcode >= 0xe000) {
          utf8.push(0xe0 | (charcode >> 12),
              0x80 | ((charcode>>6) & 0x3f),
              0x80 | (charcode & 0x3f));
        }
        // surrogate pair
        else {
          i++;
          // UTF-16 encodes 0x10000-0x10FFFF by
          // subtracting 0x10000 and splitting the
          // 20 bits of 0x0-0xFFFFF into two halves
          charcode = 0x10000 + (((charcode & 0x3ff)<<10)
            | (str.charCodeAt(i) & 0x3ff));
          utf8.push(0xf0 | (charcode >>18),
              0x80 | ((charcode>>12) & 0x3f),
              0x80 | ((charcode>>6) & 0x3f),
              0x80 | (charcode & 0x3f));
        }
      }
      return utf8;
    }
    return toUTF8Array(s);
  };

}();

(function (factory) {
  if (typeof define === 'function' && define.amd) {
      define([], factory);
  } else if (typeof exports === 'object') {
      module.exports = factory();
  }
}(function () {
    return qrcode;
}));

/* AcuiSuite · encabezado de informe igual al de Visita (logos, título, Datos generales y Georreferenciación con QR) para PDFs hechos con jsPDF */
(function(){
  var LOGO_AS="data:image/png;base64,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", LOGO_AG="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAASwAAAEsCAMAAABOo35HAAABgFBMVEVnlyrc7dyo2u4ZqMmi4JsCocpNoucBocYBoMamzjGUz16OsSzhlZvVZW6TsV3V4acGnbponkkAfv80YSnJKTYAe7zbe4QixBzM3mNLdSl9fIOfoZ2duN8AAP/pvcIAorp6yUrD5DZfxdmLcZKpVGu6GiytM09pcgpdXV9kxI7//wD8//1UuKhE0Dozk3AA/wBwdcUYo6lddhFnnQthsJ1///8/0kMAzMx2kxZ0kRthmUJ//wB//3+qqgCLqiqq//+i2eD/AADKL0H/qqrc9PH6/P/+/v4AAADFCRgBosZram4AncN0c3fs6Okyxyt52P1o01l11mYRwg7FFyVUlPpRzUZntvyHh4kDvAJxwzJwx/vX19fHJzNa0E2np6hFyzvHxsiWlpjORlJsuy23trgA//9bpfsAqau+AQvWZ3DLOUXmp6xtp1Py1tiP1eeD5/3ux8rGEB46ZxhFeBvO6vVkq/pPiCgxWBN94/4Aqv7dho3ptbkAf395s2lux9rTWmSgqg7pAAAAgHRSTlP+/v/o/x7/oWH+/v7///7//v8C//8D/////////wH/Ev7///////8R//8BCv///wH/kUgNBQL/BXKxcwICA3MDbgH/A0m9/gD//v/9///////+/////////////////////////wH/A//////+////////////////A///Av7+//Jv3KgAAD34SURBVHja7Z2JXxrZmverADEIiBpj3JNO0j33zn3vLO/MvPu+gAJlawiNCUiAQLMFGhKTtEDkX5/nOVudWqlCNPHOPZ/uTmtcqr71PL/zLOecUlJ/HZ6H8lcE9xBWY7LRaF5dPXp0ddWkg3+wMWkc/BUWhbQBVJqTWV+FX7TR+LcLCzA9avIPNpZgPMCxrA/yMXy+Kb4MvuMbIvs2sA4mzStmTIgIuAQzx5ljp5EJEnJLS/RbJldXk4N/G7AONq6aOqagzChzbESWyZgQBhEZ/e7m1cbBXzisCQXVXAJrCgok+I+bYYmv4Wb2YOkJBTb5i4W1cYVy8whABTMOpjNjZDgxtDHilY2rjb88WAeNK+J6D3SDcqBhHA6WxkzsAVGxq+bBXxKsjSsy4T1YPrYnRbisMTZBPoz0TLzYJ4DXI+S18RcCq0FJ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";
  var NAVY=[11,61,122],BLUE=[13,88,176],GRN=[46,159,69],LBLUE=[214,228,242],INK=[25,40,55],MUT=[95,110,122],INS=[244,248,252];
  function clean(s){ return String(s==null?'':s).replace(/[≤]/g,'<=').replace(/[≥]/g,'>=').replace(/[“”]/g,'"').replace(/[‘’]/g,"'").replace(/[₀-₉]/g,function(c){return String(c.charCodeAt(0)-0x2080);}).replace(/[^\x00-\xFF–—•€…]/g,''); }
  function tam(u){ return new Promise(function(r){ var im=new Image(); im.onload=function(){ r([im.naturalWidth,im.naturalHeight]); }; im.onerror=function(){ r([1,1]); }; im.src=u; }); }
  window.acuiEncabezadoPdf = function(doc, o){
    return tam(LOGO_AS).then(function(sz){
      var W=doc.internal.pageSize.getWidth(), M=o.M||12, CW=W-2*M, y;
      var tc=function(a){doc.setTextColor(a[0],a[1],a[2]);}, fc=function(a){doc.setFillColor(a[0],a[1],a[2]);}, dc=function(a){doc.setDrawColor(a[0],a[1],a[2]);};
      var font=function(s,b){doc.setFont('helvetica',b||'normal');doc.setFontSize(s);};
      var fit=function(s,w){ s=clean(s); if(doc.getTextWidth(s)<=w) return s; while(s.length>1&&doc.getTextWidth(s+'…')>w) s=s.slice(0,-1); return s+'…'; };
      var fitS=function(s,w,z0){ s=clean(s); var z=z0; doc.setFontSize(z); while(z>6.6&&doc.getTextWidth(s)>w){ z-=.2; doc.setFontSize(z); } return fit(s,w); };
      var lw=20, lh=lw*sz[1]/sz[0]; doc.addImage(LOGO_AS,'PNG',M,9,lw,lh); doc.addImage(LOGO_AG,'PNG',W-M-24,7,24,24);
      font(16,'bold'); tc(NAVY); doc.text(clean(o.titulo||'INFORME'),W/2+3,15,{align:'center'});
      font(12.5,'bold'); tc(BLUE); doc.text(clean(o.sub||''),W/2+3,21.5,{align:'center'});
      fc(BLUE); doc.roundedRect(W/2+3-25,24.5,50,6.5,3.2,3.2,'F'); font(9.5,'bolditalic'); tc([255,255,255]); doc.text(clean(o.pill||'Unidades Acuícolas'),W/2+3,29,{align:'center'});
      fc(BLUE); doc.rect(M,34.5,CW*0.62,1.1,'F'); fc(GRN); doc.rect(M+CW*0.62,34.5,CW*0.38,1.1,'F');
      font(8.5,'bold'); tc(MUT); doc.text(clean(o.izqLinea||''),M,40); font(8.5,'normal'); doc.text(clean(o.derLinea||''),W-M,40,{align:'right'});
      y=44;
      var sec=function(t,x,w,yy){ font(10.5,'bold'); var tw=doc.getTextWidth(clean(t))+14; fc(GRN); doc.triangle(x+tw-2,yy,x+tw+5,yy,x+tw+1.5,yy+7,'F'); fc(BLUE); doc.roundedRect(x,yy,tw,7,1.6,1.6,'F'); doc.rect(x+tw-3,yy,3,7,'F'); tc([255,255,255]); doc.text(clean(t),x+5,yy+4.9); dc(LBLUE); doc.setLineWidth(.5); doc.line(x+tw+5,yy+6.8,x+w,yy+6.8); return yy+9; };
      var box=function(x,yy,w,hh){ dc(LBLUE); doc.setLineWidth(.35); doc.roundedRect(x,yy,w,hh,2,2,'S'); };
      var wL=CW*0.655, xR=M+wL+4, wR=CW-wL-4, y0=sec('Datos generales',M,wL,y); sec('Georreferenciación',xR,wR,y);
      var L=o.izq||[], R=o.der||[], n=Math.max(L.length,R.length), rh=6.6, bh=n*rh+4, colW=(wL-6)/2;
      box(M,y0,wL,bh); box(xR,y0,wR,bh);
      [[L,M+3],[R,M+3+colW+1]].forEach(function(p){ p[0].forEach(function(r,k){ var yy=y0+2+k*rh, x=p[1];
        fc(INS); doc.rect(x,yy+.6,colW-1,rh-1.2,'F'); font(7.6,'bold'); tc(NAVY); doc.text(clean(r[0]),x+1.5,yy+4.3);
        font(8.4,'normal'); tc(INK); doc.text(fitS(r[1]||'—',colW-28.5,8.4),x+27,yy+4.4); }); });
      var geo=o.lat&&o.lon, qs=geo?21:0;
      [['Latitud',o.lat],['Longitud',o.lon],['msnm',o.msnm]].forEach(function(r,k){ var yy=y0+3+k*8.4; font(7.6,'bold'); tc(NAVY); doc.text(r[0],xR+3,yy+3); font(8.6,'normal'); tc(INK); doc.text(fit(r[1]||'—',wR-qs-8),xR+3,yy+7); });
      if (geo){ try{ var q=qrcode(0,'M'); q.addData('https://www.google.com/maps/search/?api=1&query='+o.lat+','+o.lon); q.make(); var nq=q.getModuleCount(), s=(qs-2)/nq, qx=xR+wR-qs-1.5, qy=y0+2.5;
        fc([255,255,255]); doc.rect(qx,qy,qs,qs,'F'); fc(NAVY); for(var a=0;a<nq;a++) for(var b=0;b<nq;b++) if(q.isDark(a,b)) doc.rect(qx+1+b*s,qy+1+a*s,s+.02,s+.02,'F');
        font(6,'bold'); tc(BLUE); doc.text('Escanear ubicación',qx+qs/2,qy+qs+3,{align:'center'}); }catch(e){} }
      return y0+bh+6;
    });
  };
  window.acuiEncabezadoSig = function(doc, texto, fecha, M){ M=M||12; var W=doc.internal.pageSize.getWidth(), CW=W-2*M;
    doc.setFont('helvetica','bold'); doc.setFontSize(8); doc.setTextColor(11,61,122); doc.text(clean(texto),M,11);
    doc.setFont('helvetica','normal'); doc.setTextColor(95,110,122); doc.text(clean(fecha||''),W-M,11,{align:'right'});
    doc.setFillColor(13,88,176); doc.rect(M,13,CW*0.62,.7,'F'); doc.setFillColor(46,159,69); doc.rect(M+CW*0.62,13,CW*0.38,.7,'F'); return 19; };
})();
