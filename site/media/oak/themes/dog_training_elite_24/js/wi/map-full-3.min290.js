var map_3_full,bounds;var markers={};var all_objs=[];var map_marker_zoom=10;var clicked=!1;var distances=[];var zips=[];function map_full_3(){let alt=!1;if(arguments.length>0){if(arguments[0].data('include-geojson')){alt=!0}}
bounds=L.latLngBounds();map_3_full=L.map('map_full_3',{maxZoom:12,zoomControl:!1,gestureHandling:!0});i=1;let locations=alt?locations_geojson_js:locations_js;locations.forEach(function(location){if(location.status_type!="off"){location_areas=[{"latitude":location.map_latitude,"longitude":location.map_longitude,"zipcodes":location.zipcodes,"zipcodes_geojson":location.zipcodes_geojson,"color":location.fran_zipcode_map_color!=undefined&&location.fran_zipcode_map_color!=''?location.fran_zipcode_map_color:'#3261A3','url':'/'+location.alias}];location.fran_zipcode_map_color=location.fran_zipcode_map_color!=undefined&&location.fran_zipcode_map_color!=''?location.fran_zipcode_map_color:'#3261A3';icon_url=location.statuses.includes('coming-soon')?'/oak/files/misc/map-pin-alt.svg':'/oak/files/misc/map-pin.svg';icon=L.icon({iconUrl:icon_url,iconSize:[50,50],iconAnchor:[25,50],popupAnchor:[0,-50]});marker=L.marker([location.map_latitude,location.map_longitude],{icon:icon});var is_shared_territory=location.home_territory_shared=='1'?!0:!1;var link,call_link,address;if(is_shared_territory){link='/'+location.territory_home_alias+'?location='+location.alias;call_link='tel:'+location.fran_phone}else{link='/'+location.territory_home_alias;call_link='tel:'+location.fran_phone}
address=`${location.fran_service_area}`;if(location.statuses.includes('coming-soon')){popup_content=`
          <div class="popup-box-content">
            <a href="${link}"><h6 class="name">${location.fran_dba}</h6></a>
            <div class="coming-soon-tag">
							<img src="/oak/files/icons/star.wash.svg">
							<span>
								Coming Soon!
							</span>
						</div>
            <div class="buttons">
              <a href="${link}" class="btn btn-secondary">Select Location</a>
            </div>
          </div>
        `}else if(location.statuses.includes('on')){popup_content=`
          <div class="popup-box-content">
            <a href="${link}"><h6 class="name">${location.fran_dba}</h6></a>
            <div class="address">${address}</div>
            <a href="${call_link}" class="call-link"><i class="fa-sharp fa-solid fa-mobile-screen-button"></i> <span>${location.fran_phone}</span></a>
            <div class="buttons">
              <a href="${link}" class="btn btn-secondary">Select Location</a>
            </div>
          </div>
        `}else{popup_content=`
          <div class="popup-box-content">
            <a href="${link}"><h6 class="name">${location.fran_dba}</h6></a>
            <div class="address">${address}</div>
            <a href="${call_link}" class="call-link"><i class="fa-sharp fa-solid fa-mobile-screen-button"></i> <span>${location.fran_phone}</span></a>
            <div class="buttons">
              <a href="${link}" class="btn btn-secondary">Select Location</a>
            </div>
          </div>
        `}
marker.on('popupclose',function(popup){box=$('#location-box-'+popup.popup.options.className.replace('popup-','')+' .location-box');box.removeClass('selected')})
marker.on('popupopen',function(popup){box=$('#location-box-'+popup.popup.options.className.replace('popup-','')+' .location-box');$('.wi-map-full-3 .location-box').removeClass('selected');box.addClass('selected')})
marker.bindPopup(popup_content,{autoPan:!0,className:"popup-"+i})
if(location.map_latitude!=''&&location.map_longitude!='')
bounds.extend([location.map_latitude,location.map_longitude]);else marker.setOpacity(0);markers[location.id]=marker;if(location.zipcodes_geojson!=null&&location.zipcodes_geojson!=''&&alt){loc_zips=location.zipcodes.split(',');loc_zips.forEach(function(zip){zips[zip]=i});zip_data=JSON.parse(location.zipcodes_geojson);final_coords=[];zip_data.forEach(function(data){if(data.geometry.type=='MultiPolygon'){data.geometry.coordinates.forEach(function(coords){final_coords=final_coords.concat(coords)})}else{final_coords=final_coords.concat(data.geometry.coordinates)}});full_obj={'type':'Feature','geometry':{type:'Polygon',coordinates:final_coords},'properties':{fran_location:location,index:i,'marker':marker,'clicked':!1}}
var color=location.fran_zipcode_map_color;geojson=L.geoJSON(full_obj,{style:{fillColor:color,weight:2,opacity:0.1,color:color,fillOpacity:0.3},onEachFeature:function(feature,layer){layer.on('click',function(e){all_objs.forEach(function(obj){obj.setStyle({fillOpacity:.3})})
layer.setStyle({fillOpacity:.5});feature.properties.marker.openPopup()})}}).addTo(map_3_full);all_objs.push(geojson)}
i++}});map_3_full.fitBounds(bounds);map_3_full.setZoom(map_3_full.getZoom()-1);for(var key in markers){markers[key].addTo(map_3_full)}
L.control.zoom({position:'bottomright'}).addTo(map_3_full);L.tileLayer('https://api.mapbox.com/styles/v1/{id}/tiles/{z}/{x}/{y}?access_token='+mapbox_api_key,{id:'mapbox/streets-v11',tileSize:512,attribution:'&copy; <a target="_blank" rel="nofollow" href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',zoomOffset:-1}).addTo(map_3_full);map_full_3_visible_markers();map_3_full.on("moveend",map_full_3_visible_markers)
document.getElementById('center-map-form').addEventListener('submit',function(e){e.preventDefault();geocode_address()})}
function geocode_address(){var zip_address=document.getElementById('cm-zip-address').value;if(zip_address!=''){loading_map_full_3('show');$.ajax({type:"POST",data:{'zip_address':zip_address},url:'/ajax/franchise/geocode_cache?admin=false'}).done(function(return_data){rdo=$.parseJSON(return_data);if(rdo.lat_lng!=undefined){order_map_full_3_boxes(rdo.lat_lng);markers[distances[0].index].openPopup();map_3_full.flyTo(markers[distances[0].index].getLatLng(),map_marker_zoom)}
loading_map_full_3('hide')})}else reset_map_full_3()}
function loading_map_full_3(show_hide){if(show_hide=='show'){$('.location-boxes-scroll').css('overflow','hidden');$('.loading-overlay').fadeIn()}else{$('.location-boxes-scroll').css('overflow','scroll');$('.loading-overlay').fadeOut()}}
function reset_map_full_3(){map_3_full.flyToBounds(bounds);$('input#cm-zip-address').val('')}
$('.reset-map-full-3').click(function(e){e.preventDefault();reset_map_full_3()});function map_full_3_visible_markers(){if($(window).width()>992){var bounds_tmp=map_3_full.getBounds(),count=0;for(var key in markers){var marker=markers[key],location_box=$('#location-box-'+key);if(bounds_tmp.contains(marker.getLatLng())===!0){location_box.fadeIn();count++}else location_box.hide()}
$('.num-locations').html(count);if(count==0)
$('.no-locations-found').show();else $('.no-locations-found').hide();order_map_full_3_boxes()}}
function order_map_full_3_boxes(point=undefined){if(point==undefined){point=map_3_full.getCenter()}else point=L.latLng([point.latitude,point.longitude])
distances=[];for(var key in markers){var marker=markers[key];lat_lng=marker.getLatLng();distances.push({index:key,distance:lat_lng.distanceTo(point),})}
distances.sort((a,b)=>a.distance-b.distance)
first=!0;i=1;distances.forEach(function(dist){$('#location-box-'+(dist.index+1)).css('order',i)
i++})}
if(navigator.geolocation){$('.wi-map-full-3 .near-me').fadeIn();$('.wi-map-full-3 .near-me button').click(function(e){e.preventDefault();var test=!1;if(!test){navigator.geolocation.getCurrentPosition(function(position){map_3_full.flyTo([position.coords.latitude,position.coords.longitude],map_marker_zoom)})}else{map_3_full.flyTo([41.922238,-111.456503],map_marker_zoom)}})}else{console.log('Geolocation is not supported for this Browser/OS.')}
$('.wi-map-full-3 .location-box').click(function(e){clicked=!0;if(e.target.tagName!='A'){box=$(this);location_num=$(this).data('location-num');if(map_3_full.getZoom()<map_marker_zoom)
map_3_full.flyTo(markers[location_num].getLatLng(),map_marker_zoom);markers[location_num].openPopup();$('.wi-map-full-3 .location-boxes .location-box').removeClass('selected');$(this).addClass('selected')}})